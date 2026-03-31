<?php
// app/Http/Controllers/Api/Annonce/PhotoAnnonceController.php

namespace App\Http\Controllers\Api\Annonce;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\PhotoAnnonce;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PhotoAnnonceController extends Controller
{
    use ApiResponse;

    // ── POST /api/v1/annonces/{id}/photos
    // Ajouter des photos à une annonce
    public function store(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'photos'    => ['required', 'array', 'min:1', 'max:10'],
            'photos.*'  => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $annonce = Annonce::find($id);

        if (!$annonce) {
            return $this->notFound('Annonce introuvable');
        }

        // Vérifier que c'est bien le propriétaire
        if ($annonce->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return $this->forbidden('Action non autorisée');
        }

        // Vérifier la limite de 20 photos par annonce
        $nbPhotosActuelles = $annonce->photos()->count();
        $nbNouvellesPhotos = count($request->file('photos'));

        if ($nbPhotosActuelles + $nbNouvellesPhotos > 20) {
            return $this->error(
                "Limite dépassée. Vous avez {$nbPhotosActuelles} photos. Maximum 20 par annonce.",
                400
            );
        }

        $photosAjoutees = [];

        foreach ($request->file('photos') as $index => $photo) {
            $path = $photo->store("annonces/{$id}", 'public');

            $photoAnnonce = PhotoAnnonce::create([
                'annonce_id' => $id,
                'url'        => Storage::url($path),
                'type'       => 'photo',
                'principale' => $nbPhotosActuelles === 0 && $index === 0,
                'ordre'      => $nbPhotosActuelles + $index,
            ]);

            $photosAjoutees[] = [
                'id'         => $photoAnnonce->id,
                'url'        => $photoAnnonce->url,
                'principale' => $photoAnnonce->principale,
                'ordre'      => $photoAnnonce->ordre,
            ];
        }

        return $this->created([
            'annonce_id'     => $id,
            'photos_ajoutees'=> $photosAjoutees,
            'total_photos'   => $annonce->photos()->count(),
        ], count($photosAjoutees) . ' photo(s) ajoutée(s) avec succès');
    }

    // ── DELETE /api/v1/annonces/{id}/photos/{photo_id}
    // Supprimer une photo
    public function destroy(int $id, int $photoId): JsonResponse
    {
        $annonce = Annonce::find($id);

        if (!$annonce) {
            return $this->notFound('Annonce introuvable');
        }

        if ($annonce->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return $this->forbidden('Action non autorisée');
        }

        $photo = PhotoAnnonce::where('id', $photoId)
                             ->where('annonce_id', $id)
                             ->first();

        if (!$photo) {
            return $this->notFound('Photo introuvable');
        }

        // Vérifier qu'il reste au moins 1 photo
        if ($annonce->photos()->count() <= 1) {
            return $this->error(
                'Impossible de supprimer la dernière photo. Ajoutez d\'abord une autre photo.',
                400
            );
        }

        // Supprimer le fichier du stockage
        $path = str_replace('/storage/', '', $photo->url);
        Storage::disk('public')->delete($path);

        $estPrincipale = $photo->principale;
        $photo->delete();

        // Si c'était la photo principale → assigner la suivante
        if ($estPrincipale) {
            $nouvellePrincipale = $annonce->photos()->first();
            $nouvellePrincipale?->update(['principale' => true]);
        }

        // Réordonner les photos restantes
        $annonce->photos()
                ->orderBy('ordre')
                ->get()
                ->each(function ($p, $index) {
                    $p->update(['ordre' => $index]);
                });

        return $this->noContent('Photo supprimée avec succès');
    }

    // ── PATCH /api/v1/annonces/{id}/photos/{photo_id}/principale
    // Définir une photo comme principale
    public function setPrincipale(int $id, int $photoId): JsonResponse
    {
        $annonce = Annonce::find($id);

        if (!$annonce) {
            return $this->notFound('Annonce introuvable');
        }

        if ($annonce->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return $this->forbidden('Action non autorisée');
        }

        $photo = PhotoAnnonce::where('id', $photoId)
                             ->where('annonce_id', $id)
                             ->first();

        if (!$photo) {
            return $this->notFound('Photo introuvable');
        }

        // Retirer l'ancienne principale
        $annonce->photos()->update(['principale' => false]);

        // Définir la nouvelle
        $photo->update(['principale' => true]);

        return $this->success([
            'photo_id'   => $photo->id,
            'principale' => true,
        ], 'Photo principale mise à jour');
    }

    // ── PATCH /api/v1/annonces/{id}/photos/reordonner
    // Réordonner les photos
    public function reordonner(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'ordre'    => ['required', 'array'],
            'ordre.*'  => ['integer', 'exists:photos_annonce,id'],
        ]);

        $annonce = Annonce::find($id);

        if (!$annonce) {
            return $this->notFound('Annonce introuvable');
        }

        if ($annonce->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return $this->forbidden('Action non autorisée');
        }

        foreach ($request->ordre as $position => $photoId) {
            PhotoAnnonce::where('id', $photoId)
                        ->where('annonce_id', $id)
                        ->update(['ordre' => $position]);
        }

        return $this->success(
            $annonce->photos()->orderBy('ordre')->get(['id', 'url', 'ordre', 'principale']),
            'Photos réordonnées avec succès'
        );
    }

    // ── GET /api/v1/annonces/{id}/photos
    // Lister les photos d'une annonce
    public function index(int $id): JsonResponse
    {
        $annonce = Annonce::find($id);

        if (!$annonce) {
            return $this->notFound('Annonce introuvable');
        }

        $photos = $annonce->photos()
                          ->orderBy('ordre')
                          ->get()
                          ->map(fn($p) => [
                              'id'         => $p->id,
                              'url'        => $p->url,
                              'type'       => $p->type,
                              'principale' => $p->principale,
                              'ordre'      => $p->ordre,
                          ]);

        return $this->success([
            'annonce_id'  => $id,
            'total'       => $photos->count(),
            'photos'      => $photos,
        ], 'Photos récupérées');
    }
}
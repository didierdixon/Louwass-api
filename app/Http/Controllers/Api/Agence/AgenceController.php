<?php
// app/Http/Controllers/Api/Agence/AgenceController.php

namespace App\Http\Controllers\Api\Agence;

use App\Http\Controllers\Controller;
use App\Http\Resources\AgenceDetailResource;
use App\Http\Resources\AgenceResource;
use App\Http\Resources\AnnonceResource;
use App\Models\Agence;
use App\Models\AvisAgence;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AgenceController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/agences
    // Lister toutes les agences actives
    public function index(Request $request): JsonResponse
    {
        $agences = Agence::actif()
            ->when(
                $request->filled('q'),
                fn($q) => $q->where('nom', 'like', '%' . $request->q . '%')
                            ->orWhere('ville', 'like', '%' . $request->q . '%')
            )
            ->when(
                $request->filled('ville'),
                fn($q) => $q->where('ville', $request->ville)
            )
            ->when(
                $request->boolean('verifie'),
                fn($q) => $q->verifie()
            )
            ->when(
                $request->filled('abonnement'),
                fn($q) => $q->where('abonnement', $request->abonnement)
            )
            ->orderBy('verifie', 'desc')
            ->orderBy('note_moyenne', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->paginated(
            $agences->through(fn($a) => new AgenceResource($a)),
            'Agences récupérées'
        );
    }

    // ── GET /api/v1/agences/{id}
    // Détail d'une agence
    public function show(string $id): JsonResponse
    {
        $agence = Agence::with(['avis.user'])
                        ->where('id', $id)
                        ->orWhere('slug', $id)
                        ->first();

        if (!$agence) {
            return $this->notFound('Agence introuvable');
        }

        return $this->success(
            new AgenceDetailResource($agence),
            'Agence récupérée'
        );
    }

    // ── GET /api/v1/agences/{id}/annonces
    // Annonces d'une agence
    public function annonces(string $id, Request $request): JsonResponse
    {
        $agence = Agence::where('id', $id)
                        ->orWhere('slug', $id)
                        ->first();

        if (!$agence) {
            return $this->notFound('Agence introuvable');
        }

        $annonces = $agence->annonces()
                           ->with(['quartier', 'photos'])
                           ->actif()
                           ->when(
                               $request->filled('type'),
                               fn($q) => $q->where('type', $request->type)
                           )
                           ->when(
                               $request->filled('transaction'),
                               fn($q) => $q->where('transaction', $request->transaction)
                           )
                           ->orderBy('created_at', 'desc')
                           ->paginate($request->per_page ?? 15);

        return $this->paginated(
            $annonces->through(fn($a) => new AnnonceResource($a)),
            'Annonces de l\'agence récupérées'
        );
    }

    // ── POST /api/v1/agences
    // Créer un profil agence (admin seulement)
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'user_id'     => ['required', 'exists:users,id'],
            'nom'         => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'telephone'   => ['required', 'string'],
            'whatsapp'    => ['nullable', 'string'],
            'email'       => ['nullable', 'email'],
            'site_web'    => ['nullable', 'url'],
            'adresse'     => ['nullable', 'string'],
            'ville'       => ['required', 'string'],
            'quartier'    => ['nullable', 'string'],
        ]);

        $agence = Agence::create($request->all());

        return $this->created(
            new AgenceDetailResource($agence),
            'Agence créée avec succès'
        );
    }

    // ── PUT /api/v1/agences/{id}
    // Modifier le profil agence
    public function update(Request $request, int $id): JsonResponse
    {
        $agence = Agence::find($id);

        if (!$agence) {
            return $this->notFound('Agence introuvable');
        }

        // Vérifier que c'est bien le propriétaire ou admin
        if ($agence->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return $this->forbidden('Action non autorisée');
        }

        $request->validate([
            'nom'         => ['sometimes', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'telephone'   => ['sometimes', 'string'],
            'whatsapp'    => ['nullable', 'string'],
            'email'       => ['nullable', 'email'],
            'site_web'    => ['nullable', 'url'],
            'adresse'     => ['nullable', 'string'],
            'ville'       => ['sometimes', 'string'],
            'quartier'    => ['nullable', 'string'],
        ]);

        $agence->update($request->except('logo'));

        return $this->success(
            new AgenceDetailResource($agence->fresh(['avis.user'])),
            'Agence mise à jour'
        );
    }

    // ── POST /api/v1/agences/{id}/logo
    // Uploader le logo
    public function uploadLogo(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $agence = Agence::find($id);

        if (!$agence) {
            return $this->notFound('Agence introuvable');
        }

        if ($agence->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return $this->forbidden('Action non autorisée');
        }

        // Supprimer l'ancien logo
        if ($agence->logo) {
            Storage::disk('public')->delete(
                str_replace('/storage/', '', $agence->logo)
            );
        }

        $path = $request->file('logo')->store('agences/logos', 'public');
        $agence->update(['logo' => Storage::url($path)]);

        return $this->success(
            ['logo' => $agence->logo],
            'Logo mis à jour'
        );
    }

    // ── GET /api/v1/agences/{id}/avis
    // Avis sur une agence
    public function avis(int $id, Request $request): JsonResponse
    {
        $agence = Agence::find($id);

        if (!$agence) {
            return $this->notFound('Agence introuvable');
        }

        $avis = $agence->avis()
                       ->with('user')
                       ->orderBy('created_at', 'desc')
                       ->paginate($request->per_page ?? 10);

        return $this->paginated(
            $avis->through(fn($a) => [
                'id'          => $a->id,
                'note'        => $a->note,
                'commentaire' => $a->commentaire,
                'user'        => [
                    'id'     => $a->user?->id,
                    'nom'    => $a->user?->prenom . ' ' . $a->user?->nom,
                    'avatar' => $a->user?->avatar,
                ],
                'created_at'  => $a->created_at?->format('d/m/Y'),
            ]),
            'Avis récupérés'
        );
    }

    // ── POST /api/v1/agences/{id}/avis
    // Laisser un avis
    public function storeAvis(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'note'        => ['required', 'integer', 'min:1', 'max:5'],
            'commentaire' => ['nullable', 'string', 'max:500'],
        ]);

        $agence = Agence::find($id);

        if (!$agence) {
            return $this->notFound('Agence introuvable');
        }

        // Vérifier si déjà un avis
        $dejaAvis = AvisAgence::where('agence_id', $id)
                              ->where('user_id', auth()->id())
                              ->exists();

        if ($dejaAvis) {
            return $this->error('Vous avez déjà laissé un avis sur cette agence', 409);
        }

        AvisAgence::create([
            'agence_id'   => $id,
            'user_id'     => auth()->id(),
            'note'        => $request->note,
            'commentaire' => $request->commentaire,
        ]);

        // Recalculer la note moyenne
        $agence->recalculerNote();

        return $this->created(null, 'Avis publié avec succès');
    }

    // ── POST /api/v1/agences/{id}/abonnement
    // Souscrire à un abonnement
    public function abonnement(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'abonnement' => ['required', 'in:starter,pro,premium'],
        ]);

        $agence = Agence::find($id);

        if (!$agence) {
            return $this->notFound('Agence introuvable');
        }

        if ($agence->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return $this->forbidden('Action non autorisée');
        }

        // Durée selon l'abonnement (1 mois)
        $expiration = now()->addMonth();

        $agence->update([
            'abonnement'           => $request->abonnement,
            'abonnement_expire_le' => $expiration,
        ]);

        return $this->success([
            'abonnement'  => $agence->abonnement,
            'expire_le'   => $expiration->format('d/m/Y'),
        ], 'Abonnement activé avec succès');
    }
}
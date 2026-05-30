<?php

namespace App\Http\Controllers\Api\Pub;

use App\Http\Controllers\Controller;
use App\Models\EspacePub;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EspacePubController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/pubs (public)
    public function index(Request $request): JsonResponse
    {
        $query = EspacePub::actif();

        if ($request->filled('position')) {
            $query->where('position', $request->position);
        }

        $pubs = $query->inRandomOrder()->get();

        // Incrémenter les vues
        foreach ($pubs as $pub) {
            $pub->increment('nb_vues');
        }

        return $this->success($pubs->map(fn($p) => [
            'id' => $p->id,
            'titre' => $p->titre,
            'description' => $p->description,
            'image' => $p->image,
            'lien' => $p->lien,
            'position' => $p->position,
            'annonceur' => $p->annonceur_nom,
        ]));
    }

    // ── POST /api/v1/pubs/{id}/clic (public)
    public function clic($id): JsonResponse
    {
        $pub = EspacePub::find($id);
        if (!$pub) return $this->notFound('Publicité introuvable');

        $pub->increment('nb_clics');
        return $this->success(['lien' => $pub->lien]);
    }

    // ── GET /api/v1/admin/pubs
    public function adminIndex(): JsonResponse
    {
        $pubs = EspacePub::orderBy('created_at', 'desc')->get();
        return $this->success($pubs);
    }

    // ── POST /api/v1/admin/pubs
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'titre' => 'required|string|max:255',
            'image' => 'required|image|max:5120',
            'lien' => 'required|url',
            'position' => 'required|in:accueil_haut,accueil_milieu,accueil_bas,annonces_lateral,annonces_entre,detail_bas',
            'annonceur_nom' => 'required|string|max:255',
            'annonceur_tel' => 'nullable|string|max:30',
            'annonceur_email' => 'nullable|email',
            'prix_mensuel' => 'nullable|numeric',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after:date_debut',
        ]);

        $imagePath = $request->file('image')->store('pubs', 'public');

        $pub = EspacePub::create([
            'titre' => $request->titre,
            'description' => $request->description,
            'image' => '/storage/' . $imagePath,
            'lien' => $request->lien,
            'position' => $request->position,
            'annonceur_nom' => $request->annonceur_nom,
            'annonceur_tel' => $request->annonceur_tel,
            'annonceur_email' => $request->annonceur_email,
            'prix_mensuel' => $request->prix_mensuel ?? 0,
            'date_debut' => $request->date_debut,
            'date_fin' => $request->date_fin,
        ]);

        return $this->success($pub, 'Publicité créée', 201);
    }

    // ── PUT /api/v1/admin/pubs/{id}
    public function update(Request $request, $id): JsonResponse
    {
        $pub = EspacePub::find($id);
        if (!$pub) return $this->notFound('Publicité introuvable');

        $data = $request->except('image');

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('pubs', 'public');
            $data['image'] = '/storage/' . $imagePath;
        }

        $pub->update($data);
        return $this->success($pub, 'Publicité modifiée');
    }

    // ── DELETE /api/v1/admin/pubs/{id}
    public function destroy($id): JsonResponse
    {
        $pub = EspacePub::find($id);
        if (!$pub) return $this->notFound('Publicité introuvable');

        $pub->delete();
        return $this->success(null, 'Publicité supprimée');
    }

    // ── GET /api/v1/admin/pubs/stats
    public function stats(): JsonResponse
    {
        return $this->success([
            'total' => EspacePub::count(),
            'actives' => EspacePub::actif()->count(),
            'vues_totales' => EspacePub::sum('nb_vues'),
            'clics_totaux' => EspacePub::sum('nb_clics'),
            'revenus_mensuels' => EspacePub::actif()->sum('prix_mensuel'),
        ]);
    }
}

<?php
// app/Http/Controllers/Api/Quartier/QuartierController.php

namespace App\Http\Controllers\Api\Quartier;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuartierDetailResource;
use App\Http\Resources\QuartierResource;
use App\Models\Annonce;
use App\Models\Quartier;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuartierController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/quartiers
    // Lister tous les quartiers actifs
    public function index(Request $request): JsonResponse
    {
        $quartiers = Quartier::where('actif', true)
            ->when(
                $request->filled('ville'),
                fn($q) => $q->where('ville', $request->ville)
            )
            ->when(
                $request->filled('q'),
                fn($q) => $q->where('nom', 'like', '%' . $request->q . '%')
            )
            ->orderBy('nom')
            ->get();

        return $this->success(
            QuartierResource::collection($quartiers),
            'Quartiers récupérés'
        );
    }

    // ── GET /api/v1/quartiers/populaires
    // Top quartiers les plus recherchés
    public function populaires(): JsonResponse
    {
        // ── Quartiers avec le plus d'annonces actives
        $quartiers = Quartier::where('actif', true)
            ->withCount([
                'annonces as nb_annonces_actives' => fn($q) =>
                    $q->where('statut', 'actif')
            ])
            ->orderBy('nb_annonces_actives', 'desc')
            ->limit(8)
            ->get();

        return $this->success(
            $quartiers->map(fn($q) => [
                'id'                  => $q->id,
                'nom'                 => $q->nom,
                'slug'                => $q->slug,
                'ville'               => $q->ville,
                'nb_annonces'         => $q->nb_annonces_actives,
                'prix_moyen_location' => $q->prix_moyen_location,
                'prix_moyen_vente'    => $q->prix_moyen_vente,
                'latitude'            => $q->latitude,
                'longitude'           => $q->longitude,
            ]),
            'Quartiers populaires récupérés'
        );
    }

    // ── GET /api/v1/quartiers/{slug}
    // Fiche détaillée d'un quartier
    public function show(string $slug): JsonResponse
    {
        $quartier = Quartier::where('slug', $slug)
                            ->orWhere('id', $slug)
                            ->where('actif', true)
                            ->first();

        if (!$quartier) {
            return $this->notFound('Quartier introuvable');
        }

        return $this->success(
            new QuartierDetailResource($quartier),
            'Quartier récupéré'
        );
    }

    // ── POST /api/v1/admin/quartiers
    // Créer un quartier (admin)
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nom'                 => ['required', 'string', 'max:100'],
            'ville'               => ['required', 'string'],
            'description'         => ['nullable', 'string'],
            'latitude'            => ['nullable', 'numeric'],
            'longitude'           => ['nullable', 'numeric'],
            'prix_moyen_location' => ['nullable', 'numeric'],
            'prix_moyen_vente'    => ['nullable', 'numeric'],
        ]);

        // Vérifier si le quartier existe déjà
        $existe = Quartier::where('nom', $request->nom)
                          ->where('ville', $request->ville)
                          ->exists();

        if ($existe) {
            return $this->error(
                'Ce quartier existe déjà pour cette ville',
                409
            );
        }

        $quartier = Quartier::create([
            ...$request->all(),
            'slug' => \Illuminate\Support\Str::slug(
                $request->nom . '-' . $request->ville
            ),
            'actif' => true,
        ]);

        return $this->created(
            new QuartierResource($quartier),
            'Quartier créé avec succès'
        );
    }

    // ── PUT /api/v1/admin/quartiers/{id}
    // Modifier un quartier (admin)
    public function update(Request $request, int $id): JsonResponse
    {
        $quartier = Quartier::find($id);

        if (!$quartier) {
            return $this->notFound('Quartier introuvable');
        }

        $request->validate([
            'nom'                 => ['sometimes', 'string', 'max:100'],
            'ville'               => ['sometimes', 'string'],
            'description'         => ['nullable', 'string'],
            'latitude'            => ['nullable', 'numeric'],
            'longitude'           => ['nullable', 'numeric'],
            'prix_moyen_location' => ['nullable', 'numeric'],
            'prix_moyen_vente'    => ['nullable', 'numeric'],
            'actif'               => ['boolean'],
        ]);

        $quartier->update($request->all());

        return $this->success(
            new QuartierResource($quartier->fresh()),
            'Quartier mis à jour'
        );
    }

    // ── GET /api/v1/admin/quartiers/stats
    // Statistiques globales par quartier (admin)
    public function stats(): JsonResponse
    {
        $stats = Quartier::where('actif', true)
            ->withCount([
                'annonces as total_annonces',
                'annonces as annonces_actives' => fn($q) =>
                    $q->where('statut', 'actif'),
                'annonces as annonces_location' => fn($q) =>
                    $q->where('transaction', 'location'),
                'annonces as annonces_vente' => fn($q) =>
                    $q->where('transaction', 'vente'),
            ])
            ->withAvg(
                ['annonces as prix_moyen_loc' => fn($q) =>
                    $q->where('transaction', 'location')->where('statut', 'actif')],
                'prix'
            )
            ->withAvg(
                ['annonces as prix_moyen_vte' => fn($q) =>
                    $q->where('transaction', 'vente')->where('statut', 'actif')],
                'prix'
            )
            ->orderBy('total_annonces', 'desc')
            ->get()
            ->map(fn($q) => [
                'id'                  => $q->id,
                'nom'                 => $q->nom,
                'ville'               => $q->ville,
                'total_annonces'      => $q->total_annonces,
                'annonces_actives'    => $q->annonces_actives,
                'annonces_location'   => $q->annonces_location,
                'annonces_vente'      => $q->annonces_vente,
                'prix_moyen_location' => round($q->prix_moyen_loc ?? 0),
                'prix_moyen_vente'    => round($q->prix_moyen_vte ?? 0),
            ]);

        return $this->success($stats, 'Statistiques quartiers récupérées');
    }

    // ── PATCH /api/v1/admin/quartiers/{id}/recalculer
    // Recalculer les prix moyens d'un quartier automatiquement
    public function recalculerPrix(int $id): JsonResponse
    {
        $quartier = Quartier::find($id);

        if (!$quartier) {
            return $this->notFound('Quartier introuvable');
        }

        $prixLocation = Annonce::actif()
            ->where('quartier_id', $id)
            ->where('transaction', 'location')
            ->avg('prix');

        $prixVente = Annonce::actif()
            ->where('quartier_id', $id)
            ->where('transaction', 'vente')
            ->avg('prix');

        $quartier->update([
            'prix_moyen_location' => $prixLocation
                ? round($prixLocation)
                : $quartier->prix_moyen_location,
            'prix_moyen_vente'    => $prixVente
                ? round($prixVente)
                : $quartier->prix_moyen_vente,
        ]);

        return $this->success([
            'quartier'            => $quartier->nom,
            'prix_moyen_location' => $quartier->prix_moyen_location,
            'prix_moyen_vente'    => $quartier->prix_moyen_vente,
        ], 'Prix moyens recalculés avec succès');
    }
}
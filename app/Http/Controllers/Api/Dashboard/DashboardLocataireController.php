<?php
// app/Http/Controllers/Api/Dashboard/DashboardLocataireController.php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnonceResource;
use App\Http\Resources\VisiteResource;
use App\Models\Annonce;
use App\Models\Visite;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardLocataireController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/dashboard/locataire/stats
    // Statistiques globales du locataire
    public function stats(): JsonResponse
    {
        $user = auth()->user();

        return $this->success([
            'nb_favoris'          => $user->favoris()->count(),
            'nb_visites_total'    => $user->visitesEnvoyees()->count(),
            'nb_visites_attente'  => $user->visitesEnvoyees()
                                         ->where('statut', 'en_attente')
                                         ->count(),
            'nb_visites_confirmees' => $user->visitesEnvoyees()
                                           ->where('statut', 'confirmee')
                                           ->count(),
            'nb_visites_terminees'  => $user->visitesEnvoyees()
                                           ->where('statut', 'terminee')
                                           ->count(),
        ], 'Statistiques récupérées');
    }

    // ── GET /api/v1/dashboard/locataire/favoris
    // Annonces favorites du locataire
    public function favoris(Request $request): JsonResponse
    {
        $favoris = Annonce::with(['quartier', 'photos'])
            ->whereHas('favoris', function ($q) {
                $q->where('user_id', auth()->id());
            })
            ->paginate($request->per_page ?? 10);

        return $this->paginated(
            $favoris->through(fn($a) => new AnnonceResource($a)),
            'Favoris récupérés'
        );
    }

    // ── GET /api/v1/dashboard/locataire/visites
    // Demandes de visite du locataire
    public function visites(Request $request): JsonResponse
    {
        $visites = Visite::with(['annonce.photos', 'proprietaire'])
            ->where('locataire_id', auth()->id())
            ->when(
                $request->statut,
                fn($q) => $q->where('statut', $request->statut)
            )
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 10);

        return $this->paginated(
            $visites->through(fn($v) => new VisiteResource($v)),
            'Visites récupérées'
        );
    }

    // ── PUT /api/v1/dashboard/locataire/profil
    // Modifier son profil
    public function updateProfil(Request $request): JsonResponse
    {
        $request->validate([
            'nom'       => ['sometimes', 'string', 'max:100'],
            'prenom'    => ['sometimes', 'string', 'max:100'],
            'telephone' => ['sometimes', 'string', 'unique:users,telephone,' . auth()->id()],
            'whatsapp'  => ['sometimes', 'string'],
        ]);

        auth()->user()->update($request->only([
            'nom', 'prenom', 'telephone', 'whatsapp'
        ]));

        return $this->success(
            auth()->user()->fresh(),
            'Profil mis à jour'
        );
    }
}
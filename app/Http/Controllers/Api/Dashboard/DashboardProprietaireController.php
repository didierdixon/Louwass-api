<?php
// app/Http/Controllers/Api/Dashboard/DashboardProprietaireController.php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnonceDetailResource;
use App\Http\Resources\AnnonceResource;
use App\Http\Resources\VisiteResource;
use App\Models\Annonce;
use App\Models\Visite;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;


class DashboardProprietaireController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/dashboard/proprio/stats
    // Statistiques globales du propriétaire
// ── GET /api/v1/dashboard/proprio/stats
public function stats(): JsonResponse
{
    $user     = auth()->user();
    $annonces = Annonce::where('user_id', $user->id);

    return $this->success([

        // ── Annonces
        'annonces' => [
            'total'      => (clone $annonces)->count(),
            'actives'    => (clone $annonces)->where('statut', 'actif')->count(),
            'en_attente' => (clone $annonces)->where('statut', 'en_attente')->count(),
            'louees'     => (clone $annonces)->where('statut', 'loue')->count(),
            'vendues'    => (clone $annonces)->where('statut', 'vendu')->count(),
            'suspendues' => (clone $annonces)->where('statut', 'suspendu')->count(),
        ],

        // ── Performances globales
        'performances' => [
            'vues_total'     => (clone $annonces)->sum('nb_vues'),
            'contacts_total' => (clone $annonces)->sum('nb_contacts'),
            'favoris_total'  => (clone $annonces)->sum('nb_favoris'),
        ],

        // ── Visites
        'visites' => [
            'total'      => Visite::where('proprietaire_id', $user->id)->count(),
            'en_attente' => Visite::where('proprietaire_id', $user->id)->where('statut', 'en_attente')->count(),
            'confirmees' => Visite::where('proprietaire_id', $user->id)->where('statut', 'confirmee')->count(),
            'terminees'  => Visite::where('proprietaire_id', $user->id)->where('statut', 'terminee')->count(),
            'annulees'   => Visite::where('proprietaire_id', $user->id)->where('statut', 'annulee')->count(),
        ],

        // ── Top annonces par vues
        'top_annonces' => (clone $annonces)
            ->where('statut', 'actif')
            ->orderBy('nb_vues', 'desc')
            ->limit(5)
            ->get(['id', 'titre', 'nb_vues', 'nb_contacts', 'nb_favoris', 'prix', 'type']),

    ], 'Statistiques récupérées');
}

// ── GET /api/v1/dashboard/proprio/stats/evolution
// Évolution mensuelle des vues et contacts
public function evolution(): JsonResponse
{
    $user    = auth()->user();
    $anneeActuelle = now()->year;

    // ── IDs des annonces du propriétaire
    $annonceIds = Annonce::where('user_id', $user->id)->pluck('id');

    // ── Évolution des annonces publiées par mois
    $annoncesParMois = Annonce::where('user_id', $user->id)
        ->selectRaw('MONTH(created_at) as mois, COUNT(*) as total')
        ->whereYear('created_at', $anneeActuelle)
        ->groupBy('mois')
        ->pluck('total', 'mois');

    // ── Évolution des visites par mois
    $visitesParMois = Visite::where('proprietaire_id', $user->id)
        ->selectRaw('MONTH(created_at) as mois, COUNT(*) as total')
        ->whereYear('created_at', $anneeActuelle)
        ->groupBy('mois')
        ->pluck('total', 'mois');

    // ── Évolution des messages reçus par mois
    $messagesParMois = \App\Models\Conversation::where('proprietaire_id', $user->id)
        ->selectRaw('MONTH(created_at) as mois, SUM(non_lus_proprietaire) as total')
        ->whereYear('created_at', $anneeActuelle)
        ->groupBy('mois')
        ->pluck('total', 'mois');

    // ── Construire les 12 mois
    $evolution = collect(range(1, 12))->map(fn($m) => [
        'mois'      => $m,
        'label'     => now()->month($m)->locale('fr')->monthName,
        'annonces'  => $annoncesParMois[$m] ?? 0,
        'visites'   => $visitesParMois[$m]  ?? 0,
        'messages'  => $messagesParMois[$m] ?? 0,
    ]);

    return $this->success([
        'annee'     => $anneeActuelle,
        'evolution' => $evolution,
        'totaux'    => [
            'annonces' => $annoncesParMois->sum(),
            'visites'  => $visitesParMois->sum(),
            'messages' => $messagesParMois->sum(),
        ],
    ], 'Évolution mensuelle récupérée');
}

// ── GET /api/v1/dashboard/proprio/stats/annonces/{id}
// Stats détaillées d'une annonce spécifique
public function statsAnnonce(int $id): JsonResponse
{
    $annonce = Annonce::where('id', $id)
                     ->where('user_id', auth()->id())
                     ->first();

    if (!$annonce) {
        return $this->notFound('Annonce introuvable');
    }

    // ── Visites de cette annonce par statut
    $visites = Visite::where('annonce_id', $id);

    // ── Évolution des visites par mois
    $visitesParMois = (clone $visites)
        ->selectRaw('MONTH(created_at) as mois, COUNT(*) as total')
        ->whereYear('created_at', now()->year)
        ->groupBy('mois')
        ->pluck('total', 'mois');

    return $this->success([
        'annonce' => [
            'id'          => $annonce->id,
            'titre'       => $annonce->titre,
            'type'        => $annonce->type,
            'transaction' => $annonce->transaction,
            'prix'        => $annonce->prix,
            'statut'      => $annonce->statut,
            'created_at'  => $annonce->created_at?->format('d/m/Y'),
        ],
        'performances' => [
            'nb_vues'     => $annonce->nb_vues,
            'nb_contacts' => $annonce->nb_contacts,
            'nb_favoris'  => $annonce->nb_favoris,
        ],
        'visites' => [
            'total'      => (clone $visites)->count(),
            'en_attente' => (clone $visites)->where('statut', 'en_attente')->count(),
            'confirmees' => (clone $visites)->where('statut', 'confirmee')->count(),
            'terminees'  => (clone $visites)->where('statut', 'terminee')->count(),
            'annulees'   => (clone $visites)->where('statut', 'annulee')->count(),
        ],
        'evolution_visites' => collect(range(1, 12))->map(fn($m) => [
            'mois'    => $m,
            'label'   => now()->month($m)->locale('fr')->monthName,
            'visites' => $visitesParMois[$m] ?? 0,
        ]),
    ], 'Statistiques de l\'annonce récupérées');
}

    // ── GET /api/v1/dashboard/proprio/annonces
    // Annonces du propriétaire connecté
    public function annonces(Request $request): JsonResponse
    {
        $annonces = Annonce::with(['quartier', 'photos'])
            ->where('user_id', auth()->id())
            ->when(
                $request->statut,
                fn($q) => $q->where('statut', $request->statut)
            )
            ->when(
                $request->type,
                fn($q) => $q->where('type', $request->type)
            )
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 10);

        return $this->paginated(
            $annonces->through(fn($a) => new AnnonceResource($a)),
            'Annonces récupérées'
        );
    }

    // ── GET /api/v1/dashboard/proprio/visites
    // Visites reçues par le propriétaire
    public function visites(Request $request): JsonResponse
    {
        $visites = Visite::with(['annonce.photos', 'locataire'])
            ->where('proprietaire_id', auth()->id())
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

    // ── PUT /api/v1/dashboard/proprio/profil
    // Modifier son profil propriétaire
    public function updateProfil(Request $request): JsonResponse
    {
        $request->validate([
            'nom'       => ['sometimes', 'string', 'max:100'],
            'prenom'    => ['sometimes', 'string', 'max:100'],
            'telephone' => ['sometimes', 'string', 'unique:users,telephone,' . auth()->id()],
            'whatsapp'  => ['sometimes', 'string'],
            'avatar'    => ['sometimes', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $user = auth()->user();

        // Upload avatar
        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->update(['avatar' => \Storage::url($path)]);
        }

        $user->update($request->only([
            'nom', 'prenom', 'telephone', 'whatsapp'
        ]));

        return $this->success(
            $user->fresh(),
            'Profil mis à jour'
        );
    }

    // ── GET /api/v1/dashboard/proprio/paiements
    // Historique des paiements (placeholder)
    public function paiements(Request $request): JsonResponse
    {
        // À connecter à votre système de paiement (Orange Money, Wave)
        return $this->success([
            'paiements' => [],
            'total_depense' => 0,
        ], 'Historique des paiements récupéré');
    }
}
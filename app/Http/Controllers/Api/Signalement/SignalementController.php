<?php
// app/Http/Controllers/Api/Signalement/SignalementController.php

namespace App\Http\Controllers\Api\Signalement;

use App\Http\Controllers\Controller;
use App\Http\Resources\SignalementResource;
use App\Models\Agence;
use App\Models\Annonce;
use App\Models\Signalement;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SignalementController extends Controller
{
    use ApiResponse;

    // ── POST /api/v1/signalements
    // Signaler une annonce, un utilisateur ou une agence
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'type_cible'  => ['required', 'in:annonce,utilisateur,agence'],
            'cible_id'    => ['required', 'integer'],
            'motif'       => ['required', 'in:arnaque,contenu_inapproprie,doublon,fausses_informations,prix_incorrect,photos_incorrectes,autre'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        // ── Vérifier que la cible existe
        $cibleExiste = match ($request->type_cible) {
            'annonce'     => Annonce::find($request->cible_id) !== null,
            'utilisateur' => User::find($request->cible_id) !== null,
            'agence'      => Agence::find($request->cible_id) !== null,
            default       => false,
        };

        if (!$cibleExiste) {
            return $this->notFound(
                ucfirst($request->type_cible) . ' introuvable'
            );
        }

        // ── Vérifier qu'on ne signale pas soi-même
        if ($request->type_cible === 'utilisateur'
            && $request->cible_id === auth()->id()) {
            return $this->error('Vous ne pouvez pas vous signaler vous-même', 400);
        }

        // ── Vérifier si déjà signalé
        $dejaSignale = Signalement::where('user_id', auth()->id())
                                  ->where('type_cible', $request->type_cible)
                                  ->where('cible_id', $request->cible_id)
                                  ->exists();

        if ($dejaSignale) {
            return $this->error(
                'Vous avez déjà signalé ce contenu',
                409
            );
        }

        $signalement = Signalement::create([
            'user_id'     => auth()->id(),
            'type_cible'  => $request->type_cible,
            'cible_id'    => $request->cible_id,
            'motif'       => $request->motif,
            'description' => $request->description,
            'statut'      => 'en_attente',
        ]);

        $signalement->load('user');

        return $this->created(
            new SignalementResource($signalement),
            'Signalement envoyé avec succès. Notre équipe va l\'examiner.'
        );
    }

    // ── GET /api/v1/signalements
    // Lister tous les signalements (admin)
    public function index(Request $request): JsonResponse
    {
        $signalements = Signalement::with(['user', 'traitePar'])
            ->when(
                $request->filled('statut'),
                fn($q) => $q->where('statut', $request->statut)
            )
            ->when(
                $request->filled('type_cible'),
                fn($q) => $q->where('type_cible', $request->type_cible)
            )
            ->when(
                $request->filled('motif'),
                fn($q) => $q->where('motif', $request->motif)
            )
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return $this->paginated(
            $signalements->through(fn($s) => new SignalementResource($s)),
            'Signalements récupérés'
        );
    }

    // ── GET /api/v1/admin/signalements/stats
    // Statistiques des signalements
    public function stats(): JsonResponse
    {
        return $this->success([
            'total'       => Signalement::count(),
            'en_attente'  => Signalement::where('statut', 'en_attente')->count(),
            'en_cours'    => Signalement::where('statut', 'en_cours')->count(),
            'traites'     => Signalement::where('statut', 'traite')->count(),
            'rejetes'     => Signalement::where('statut', 'rejete')->count(),

            // ── Par type de cible
            'par_type' => [
                'annonces'     => Signalement::where('type_cible', 'annonce')->count(),
                'utilisateurs' => Signalement::where('type_cible', 'utilisateur')->count(),
                'agences'      => Signalement::where('type_cible', 'agence')->count(),
            ],

            // ── Par motif
            'par_motif' => [
                'arnaque'             => Signalement::where('motif', 'arnaque')->count(),
                'contenu_inapproprie' => Signalement::where('motif', 'contenu_inapproprie')->count(),
                'doublon'             => Signalement::where('motif', 'doublon')->count(),
                'fausses_informations'=> Signalement::where('motif', 'fausses_informations')->count(),
                'autre'               => Signalement::where('motif', 'autre')->count(),
            ],
        ], 'Statistiques signalements récupérées');
    }

    // ── PATCH /api/v1/admin/signalements/{id}/traiter
    // Traiter un signalement (admin)
    public function traiter(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'statut'     => ['required', 'in:en_cours,traite,rejete'],
            'note_admin' => ['nullable', 'string', 'max:500'],
            'action'     => ['nullable', 'in:suspendre_annonce,bannir_user,aucune'],
        ]);

        $signalement = Signalement::find($id);

        if (!$signalement) {
            return $this->notFound('Signalement introuvable');
        }

        $signalement->update([
            'statut'     => $request->statut,
            'note_admin' => $request->note_admin,
            'traite_par' => auth()->id(),
            'traite_le'  => now(),
        ]);

        // ── Actions automatiques selon la décision
        if ($request->statut === 'traite') {
            match ($request->action ?? 'aucune') {

                'suspendre_annonce' => $this->suspendreAnnonce($signalement),
                'bannir_user'       => $this->bannirUser($signalement),
                default             => null,
            };
        }

        $signalement->load(['user', 'traitePar']);

        return $this->success(
            new SignalementResource($signalement),
            'Signalement traité avec succès'
        );
    }

    // ── DELETE /api/v1/admin/signalements/{id}
    // Supprimer un signalement
    public function destroy(int $id): JsonResponse
    {
        $signalement = Signalement::find($id);

        if (!$signalement) {
            return $this->notFound('Signalement introuvable');
        }

        $signalement->delete();

        return $this->noContent('Signalement supprimé');
    }

    // ── Actions privées
    private function suspendreAnnonce(Signalement $signalement): void
    {
        if ($signalement->type_cible === 'annonce') {
            Annonce::find($signalement->cible_id)
                   ?->update(['statut' => 'suspendu']);
        }
    }

    private function bannirUser(Signalement $signalement): void
    {
        if ($signalement->type_cible === 'utilisateur') {
            $user = User::find($signalement->cible_id);
            if ($user && $user->role !== 'admin') {
                $user->update(['actif' => false]);
                $user->annonces()->update(['statut' => 'suspendu']);
            }
        }
    }
}
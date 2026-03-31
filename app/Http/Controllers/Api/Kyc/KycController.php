<?php
// app/Http/Controllers/Api/Kyc/KycController.php

namespace App\Http\Controllers\Api\Kyc;

use App\Http\Controllers\Controller;
use App\Http\Resources\KycResource;
use App\Models\KycVerification;
use App\Models\Notification;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;


/**
 * @group KYC & Badges
 *
 * Vérification d'identité et système de badges
 */
class KycController extends Controller
{
    use ApiResponse;
    /**
     * Soumettre un KYC
     *
     * @bodyParam type_document string required Type de document. Example: cni
     * @bodyParam document_recto file required Photo recto du document.
     * @bodyParam document_verso file Photo verso (CNI uniquement).
     * @bodyParam selfie file required Selfie avec le document.
     * @bodyParam nom_document string required Nom sur le document. Example: Ndiaye
     * @bodyParam prenom_document string required Prénom sur le document. Example: Fatou
     * @bodyParam numero_document string required Numéro du document. Example: 1234567890
     * @bodyParam date_naissance string Date de naissance. Example: 1990-05-15
     * @bodyParam date_expiration string Date d'expiration. Example: 2028-05-14
     *
     * @response 201 { "success": true, "message": "KYC soumis" }
     * @response 409 { "success": false, "message": "KYC déjà en cours" }
     */

    // ── POST /api/v1/kyc/soumettre
    // Soumettre son KYC
    public function soumettre(Request $request): JsonResponse
    {
        $request->validate([
            'type_document'  => ['required', 'in:cni,passeport,rccm'],
            'document_recto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'document_verso' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'selfie'         => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'nom_document'   => ['required', 'string', 'max:100'],
            'prenom_document'=> ['required', 'string', 'max:100'],
            'numero_document'=> ['required', 'string', 'max:50'],
            'date_naissance' => ['nullable', 'date', 'before:today'],
            'date_expiration'=> ['nullable', 'date', 'after:today'],
        ]);

        $user = auth()->user();

        // ── Vérifier si KYC déjà approuvé
        if ($user->kyc_verifie) {
            return $this->error('Votre identité est déjà vérifiée.', 400);
        }

        // ── Vérifier si KYC en cours
        $kycEnCours = KycVerification::where('user_id', $user->id)
                                     ->whereIn('statut', ['en_attente', 'en_cours'])
                                     ->exists();

        if ($kycEnCours) {
            return $this->error(
                'Vous avez déjà un KYC en cours de traitement. Patientez.',
                409
            );
        }

        // ── Upload des documents
        $userId = $user->id;

        $rectoPath  = $request->file('document_recto')
                              ->store("kyc/{$userId}", 'public');
        $versoPath  = $request->hasFile('document_verso')
                              ? $request->file('document_verso')
                                        ->store("kyc/{$userId}", 'public')
                              : null;
        $selfiePath = $request->file('selfie')
                              ->store("kyc/{$userId}/selfies", 'public');

        // ── Créer la demande KYC
        $kyc = KycVerification::create([
            'user_id'         => $userId,
            'type_document'   => $request->type_document,
            'document_recto'  => Storage::url($rectoPath),
            'document_verso'  => $versoPath ? Storage::url($versoPath) : null,
            'selfie'          => Storage::url($selfiePath),
            'nom_document'    => $request->nom_document,
            'prenom_document' => $request->prenom_document,
            'numero_document' => $request->numero_document,
            'date_naissance'  => $request->date_naissance,
            'date_expiration' => $request->date_expiration,
            'statut'          => 'en_attente',
        ]);

        // ── Notifier l'admin
        Notification::envoyer(
            userId:  1, // Admin principal
            type:    'systeme',
            titre:   'Nouveau KYC à valider',
            message: "{$user->prenom} {$user->nom} a soumis une demande KYC ({$request->type_document}).",
            data:    ['kyc_id' => $kyc->id, 'user_id' => $userId],
        );

        return $this->created(
            new KycResource($kyc),
            'Demande KYC soumise avec succès. Validation sous 24-48h.'
        );
    }
        /**
     * Statut KYC et badges
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "kyc_verifie": true,
     *     "score_fiabilite": 60,
     *     "badges": [
     *       { "code": "kyc_verifie", "label": "Identité vérifiée", "couleur": "blue" }
     *     ]
     *   }
     * }
     */

    // ── GET /api/v1/kyc/statut
    // Voir le statut de son KYC
    public function statut(): JsonResponse
    {
        $user = auth()->user();
        $kyc  = KycVerification::where('user_id', $user->id)
                               ->latest()
                               ->first();

        return $this->success([
            'kyc_verifie'     => $user->kyc_verifie,
            'kyc_verifie_le'  => $user->kyc_verifie_le?->format('d/m/Y'),
            'score_fiabilite' => $user->score_fiabilite,
            'badges'          => $user->badges,
            'derniere_demande'=> $kyc ? new KycResource($kyc) : null,
        ], 'Statut KYC récupéré');
    }
        /**
     * Badges publics d'un utilisateur
     *
     * @unauthenticated
     * @urlParam userId integer required ID de l'utilisateur. Example: 1
     *
     * @response 200 { "success": true, "data": { "badges": [] } }
     */

    // ── GET /api/v1/admin/kyc
    // Lister tous les KYC (admin)
    public function index(Request $request): JsonResponse
    {

        $kycs = KycVerification::with(['user', 'traitePar'])
            ->when(
                $request->filled('statut'),
                fn($q) => $q->where('statut', $request->statut)
            )
            ->when(
                $request->filled('type_document'),
                fn($q) => $q->where('type_document', $request->type_document)
            )
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return $this->paginated(
            $kycs->through(fn($k) => new KycResource($k)),
            'KYC récupérés'
        );
    }

    // ── GET /api/v1/admin/kyc/stats
    // Statistiques KYC
    public function stats(): JsonResponse
    {
        return $this->success([
            'total'      => KycVerification::count(),
            'en_attente' => KycVerification::where('statut', 'en_attente')->count(),
            'en_cours'   => KycVerification::where('statut', 'en_cours')->count(),
            'approuves'  => KycVerification::where('statut', 'approuve')->count(),
            'rejetes'    => KycVerification::where('statut', 'rejete')->count(),
            'par_type'   => [
                'cni'       => KycVerification::where('type_document', 'cni')->count(),
                'passeport' => KycVerification::where('type_document', 'passeport')->count(),
                'rccm'      => KycVerification::where('type_document', 'rccm')->count(),
            ],
        ], 'Statistiques KYC');
    }

    // ── GET /api/v1/admin/kyc/{id}
    // Voir le détail d'un KYC
    public function show(int $id): JsonResponse
    {
        $kyc = KycVerification::with(['user', 'traitePar'])->find($id);

        if (!$kyc) {
            return $this->notFound('Demande KYC introuvable');
        }

        // Marquer en cours si en attente
        if ($kyc->statut === 'en_attente') {
            $kyc->update(['statut' => 'en_cours']);
        }

        return $this->success(
            new KycResource($kyc),
            'KYC récupéré'
        );
    }

    // ── PATCH /api/v1/admin/kyc/{id}/approuver
    // Approuver un KYC
    public function approuver(int $id): JsonResponse
    {
        $kyc = KycVerification::with('user')->find($id);

        if (!$kyc) {
            return $this->notFound('Demande KYC introuvable');
        }

        if ($kyc->statut === 'approuve') {
            return $this->error('Ce KYC est déjà approuvé.', 400);
        }

        // ── Approuver le KYC
        $kyc->update([
            'statut'     => 'approuve',
            'traite_par' => auth()->id(),
            'traite_le'  => now(),
        ]);

        // ── Marquer l'utilisateur comme vérifié
        $kyc->user->update([
            'kyc_verifie'    => true,
            'kyc_verifie_le' => now(),
        ]);

        // ── Recalculer le score
        $score = $kyc->user->calculerScore();
        $kyc->user->update(['score_fiabilite' => $score]);

        // ── Notifier l'utilisateur
        Notification::envoyer(
            userId:  $kyc->user_id,
            type:    'systeme',
            titre:   'Identité vérifiée ✅',
            message: 'Votre identité a été vérifiée avec succès. Vous obtenez le badge "Identité vérifiée".',
            data:    ['badge' => 'kyc_verifie'],
        );

        return $this->success(
            new KycResource($kyc->fresh('user')),
            'KYC approuvé — badge vérifié attribué'
        );
    }

    // ── PATCH /api/v1/admin/kyc/{id}/rejeter
    // Rejeter un KYC
    public function rejeter(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'motif' => ['required', 'string', 'max:500'],
        ]);

        $kyc = KycVerification::with('user')->find($id);

        if (!$kyc) {
            return $this->notFound('Demande KYC introuvable');
        }

        $kyc->update([
            'statut'      => 'rejete',
            'motif_rejet' => $request->motif,
            'traite_par'  => auth()->id(),
            'traite_le'   => now(),
        ]);

        // ── Notifier l'utilisateur
        Notification::envoyer(
            userId:  $kyc->user_id,
            type:    'systeme',
            titre:   'Demande KYC rejetée',
            message: "Votre demande KYC a été rejetée. Motif : {$request->motif}",
            data:    ['kyc_id' => $kyc->id],
        );

        return $this->success(
            new KycResource($kyc),
            'KYC rejeté'
        );
    }

    // ── GET /api/v1/utilisateurs/{id}/badges
    // Voir les badges publics d'un utilisateur
    public function badges(int $userId): JsonResponse
    {
        $user = \App\Models\User::find($userId);

        if (!$user) {
            return $this->notFound('Utilisateur introuvable');
        }

        return $this->success([
            'user' => [
                'id'             => $user->id,
                'nom'            => $user->prenom . ' ' . $user->nom,
                'role'           => $user->role,
                'avatar'         => $user->avatar,
                'score_fiabilite'=> $user->score_fiabilite,
                'membre_depuis'  => $user->created_at?->format('d/m/Y'),
            ],
            'badges'          => $user->badges,
            'kyc_verifie'     => $user->kyc_verifie,
            'tel_verifie'     => $user->telephone_verifie,
            'nb_annonces'     => $user->annonces()->where('statut', 'actif')->count(),
            'note_moyenne'    => $user->note_moyenne,
            'nb_avis'         => $user->avisRecus()->where('statut', 'approuve')->count(),
        ], 'Badges récupérés');
    }
}
<?php
// app/Http/Controllers/Api/Sponsoring/SponsoringController.php

namespace App\Http\Controllers\Api\Sponsoring;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Sponsorisation;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SponsoringController extends Controller
{
    use ApiResponse;

    // ── Formules disponibles
    private array $formules = [
        'starter' => [
            'label'       => 'Starter',
            'duree_jours' => 7,
            'prix'        => 5000,
            'description' => 'Annonce mise en avant pendant 7 jours',
            'avantages'   => [
                'Badge "Sponsorisé" sur l\'annonce',
                'Affichage en tête de liste',
                'Visibilité x3',
            ],
        ],
        'pro' => [
            'label'       => 'Pro',
            'duree_jours' => 15,
            'prix'        => 9000,
            'description' => 'Annonce mise en avant pendant 15 jours',
            'avantages'   => [
                'Badge "Sponsorisé" sur l\'annonce',
                'Affichage en tête de liste',
                'Visibilité x5',
                'Notification aux locataires matchants',
            ],
        ],
        'premium' => [
            'label'       => 'Premium',
            'duree_jours' => 30,
            'prix'        => 15000,
            'description' => 'Annonce mise en avant pendant 30 jours',
            'avantages'   => [
                'Badge "Sponsorisé" sur l\'annonce',
                'Affichage en tête de liste',
                'Visibilité x10',
                'Notification aux locataires matchants',
                'Mise en avant sur la page d\'accueil',
                'Statistiques détaillées',
            ],
        ],
    ];

    // ── GET /api/v1/sponsoring/formules
    // Voir les formules disponibles
    public function formules(): JsonResponse
    {
        return $this->success(
            $this->formules,
            'Formules de sponsoring disponibles'
        );
    }

    // ── POST /api/v1/sponsoring/initier
    // Initier un sponsoring
    public function initier(Request $request): JsonResponse
    {
        $request->validate([
            'annonce_id'       => ['required', 'exists:annonces,id'],
            'formule'          => ['required', 'in:starter,pro,premium'],
            'methode_paiement' => ['required', 'in:orange_money,wave,free_money,carte'],
        ]);

        $annonce = Annonce::find($request->annonce_id);

        // ── Vérifier que c'est bien le propriétaire
        if ($annonce->user_id !== auth()->id()) {
            return $this->forbidden('Vous ne pouvez sponsoriser que vos propres annonces');
        }

        // ── Vérifier que l'annonce est active
        if ($annonce->statut !== 'actif') {
            return $this->error(
                'Seules les annonces actives peuvent être sponsorisées',
                400
            );
        }

        // ── Vérifier si déjà sponsorisée
        $dejaActif = Sponsorisation::where('annonce_id', $request->annonce_id)
                                   ->where('statut_paiement', 'paye')
                                   ->where('fin_le', '>=', now())
                                   ->exists();

        if ($dejaActif) {
            return $this->error(
                'Cette annonce est déjà sponsorisée. Attendez la fin du sponsoring actuel.',
                409
            );
        }

        $formule = $this->formules[$request->formule];

        // ── Créer la sponsorisation en attente
        $sponsorisation = Sponsorisation::create([
            'annonce_id'       => $request->annonce_id,
            'user_id'          => auth()->id(),
            'formule'          => $request->formule,
            'montant'          => $formule['prix'],
            'devise'           => 'XOF',
            'debut_le'         => now(),
            'fin_le'           => now()->addDays($formule['duree_jours']),
            'statut_paiement'  => 'en_attente',
            'methode_paiement' => $request->methode_paiement,
        ]);

        // ── Instructions de paiement selon la méthode
        $instructions = $this->getInstructionsPaiement(
            $request->methode_paiement,
            $formule['prix'],
            $sponsorisation->id
        );

        return $this->created([
            'sponsorisation_id' => $sponsorisation->id,
            'formule'           => $formule['label'],
            'montant'           => $formule['prix'],
            'devise'            => 'XOF',
            'duree'             => $formule['duree_jours'] . ' jours',
            'methode_paiement'  => $request->methode_paiement,
            'instructions'      => $instructions,
            'statut'            => 'en_attente',
        ], 'Sponsoring initié. Suivez les instructions pour finaliser le paiement.');
    }

    // ── POST /api/v1/sponsoring/{id}/confirmer
    // Confirmer le paiement (admin ou webhook)
    public function confirmerPaiement(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'reference_paiement' => ['required', 'string'],
        ]);

        $sponsorisation = Sponsorisation::with('annonce')->find($id);

        if (!$sponsorisation) {
            return $this->notFound('Sponsorisation introuvable');
        }

        if ($sponsorisation->statut_paiement === 'paye') {
            return $this->error('Ce paiement est déjà confirmé', 400);
        }

        // ── Confirmer le paiement
        $sponsorisation->update([
            'statut_paiement'    => 'paye',
            'reference_paiement' => $request->reference_paiement,
            'debut_le'           => now(),
            'fin_le'             => now()->addDays(
                $this->formules[$sponsorisation->formule]['duree_jours']
            ),
        ]);

        // ── Activer le sponsoring sur l'annonce
        $sponsorisation->annonce->update([
            'sponsorise'           => true,
            'sponsorise_jusqu_au'  => $sponsorisation->fin_le,
        ]);

        return $this->success([
            'sponsorisation_id' => $sponsorisation->id,
            'annonce_id'        => $sponsorisation->annonce_id,
            'actif_jusqu_au'    => $sponsorisation->fin_le->format('d/m/Y H:i'),
        ], 'Paiement confirmé — annonce sponsorisée avec succès');
    }

    // ── GET /api/v1/sponsoring/mes-sponsorisations
    // Voir ses sponsorisations
    public function mesSponsorisations(Request $request): JsonResponse
    {
        $sponsorisations = Sponsorisation::with('annonce.photos')
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 10);

        return $this->paginated(
            $sponsorisations->through(fn($s) => [
                'id'                => $s->id,
                'formule'           => $s->formule,
                'montant'           => $s->montant,
                'statut_paiement'   => $s->statut_paiement,
                'methode_paiement'  => $s->methode_paiement,
                'debut_le'          => $s->debut_le?->format('d/m/Y'),
                'fin_le'            => $s->fin_le?->format('d/m/Y'),
                'actif'             => $s->estActif(),
                'nb_vues'           => $s->nb_vues_sponsoring,
                'annonce'           => [
                    'id'    => $s->annonce?->id,
                    'titre' => $s->annonce?->titre,
                    'photo' => $s->annonce?->photos
                                  ->where('principale', true)
                                  ->first()?->url,
                ],
            ]),
            'Sponsorisations récupérées'
        );
    }

    // ── GET /api/v1/admin/sponsoring
    // Toutes les sponsorisations (admin)
    public function adminIndex(Request $request): JsonResponse
    {
        $sponsorisations = Sponsorisation::with(['annonce', 'user'])
            ->when(
                $request->filled('statut'),
                fn($q) => $q->where('statut_paiement', $request->statut)
            )
            ->when(
                $request->filled('formule'),
                fn($q) => $q->where('formule', $request->formule)
            )
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return $this->paginated(
            $sponsorisations->through(fn($s) => [
                'id'                 => $s->id,
                'formule'            => $s->formule,
                'montant'            => $s->montant,
                'statut_paiement'    => $s->statut_paiement,
                'methode_paiement'   => $s->methode_paiement,
                'reference_paiement' => $s->reference_paiement,
                'debut_le'           => $s->debut_le?->format('d/m/Y'),
                'fin_le'             => $s->fin_le?->format('d/m/Y'),
                'actif'              => $s->estActif(),
                'nb_vues'            => $s->nb_vues_sponsoring,
                'annonce'            => [
                    'id'    => $s->annonce?->id,
                    'titre' => $s->annonce?->titre,
                ],
                'user' => [
                    'id'    => $s->user?->id,
                    'nom'   => $s->user?->prenom . ' ' . $s->user?->nom,
                    'email' => $s->user?->email,
                ],
                'created_at' => $s->created_at?->format('d/m/Y H:i'),
            ]),
            'Sponsorisations récupérées'
        );
    }

    // ── GET /api/v1/admin/sponsoring/stats
    // Statistiques des sponsorisations
    public function adminStats(): JsonResponse
    {
        $revenuTotal = Sponsorisation::where('statut_paiement', 'paye')->sum('montant');

        return $this->success([
            'total'           => Sponsorisation::count(),
            'actives'         => Sponsorisation::where('statut_paiement', 'paye')
                                               ->where('fin_le', '>=', now())->count(),
            'en_attente'      => Sponsorisation::where('statut_paiement', 'en_attente')->count(),
            'revenu_total'    => $revenuTotal,
            'revenu_ce_mois'  => Sponsorisation::where('statut_paiement', 'paye')
                                               ->whereMonth('created_at', now()->month)
                                               ->whereYear('created_at', now()->year)
                                               ->sum('montant'),
            'par_formule' => [
                'starter' => Sponsorisation::where('formule', 'starter')
                                           ->where('statut_paiement', 'paye')->count(),
                'pro'     => Sponsorisation::where('formule', 'pro')
                                           ->where('statut_paiement', 'paye')->count(),
                'premium' => Sponsorisation::where('formule', 'premium')
                                           ->where('statut_paiement', 'paye')->count(),
            ],
            'par_methode' => [
                'orange_money' => Sponsorisation::where('methode_paiement', 'orange_money')
                                                ->where('statut_paiement', 'paye')->count(),
                'wave'         => Sponsorisation::where('methode_paiement', 'wave')
                                                ->where('statut_paiement', 'paye')->count(),
                'free_money'   => Sponsorisation::where('methode_paiement', 'free_money')
                                                ->where('statut_paiement', 'paye')->count(),
            ],
        ], 'Statistiques sponsoring récupérées');
    }

    // ── PATCH /api/v1/admin/sponsoring/{id}/offrir
    // Offrir un sponsoring gratuitement (admin)
    public function offrir(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'formule' => ['required', 'in:starter,pro,premium'],
        ]);

        $annonce = Annonce::find($id);

        if (!$annonce) {
            return $this->notFound('Annonce introuvable');
        }

        $formule = $this->formules[$request->formule];

        $sponsorisation = Sponsorisation::create([
            'annonce_id'       => $id,
            'user_id'          => $annonce->user_id,
            'formule'          => $request->formule,
            'montant'          => 0,
            'devise'           => 'XOF',
            'debut_le'         => now(),
            'fin_le'           => now()->addDays($formule['duree_jours']),
            'statut_paiement'  => 'paye',
            'methode_paiement' => 'admin',
            'reference_paiement' => 'OFFERT-ADMIN-' . now()->format('YmdHis'),
        ]);

        $annonce->update([
            'sponsorise'          => true,
            'sponsorise_jusqu_au' => $sponsorisation->fin_le,
        ]);

        return $this->success([
            'annonce'        => $annonce->titre,
            'formule'        => $formule['label'],
            'actif_jusqu_au' => $sponsorisation->fin_le->format('d/m/Y'),
        ], 'Sponsoring offert avec succès');
    }

    // ── PATCH /api/v1/admin/sponsoring/{id}/annuler
    // Annuler un sponsoring (admin)
    public function annuler(int $id): JsonResponse
    {
        $sponsorisation = Sponsorisation::with('annonce')->find($id);

        if (!$sponsorisation) {
            return $this->notFound('Sponsorisation introuvable');
        }

        $sponsorisation->update(['statut_paiement' => 'rembourse']);

        // ── Désactiver le sponsoring sur l'annonce
        $sponsorisation->annonce?->update([
            'sponsorise'          => false,
            'sponsorise_jusqu_au' => null,
        ]);

        return $this->success(null, 'Sponsoring annulé');
    }

    // ── Instructions de paiement selon la méthode
    private function getInstructionsPaiement(
        string $methode,
        float  $montant,
        int    $sponsorisationId
    ): array {
        $reference = 'LOUWASS-SP-' . $sponsorisationId;

        return match ($methode) {
            'orange_money' => [
                'etapes' => [
                    'Composez #144# sur votre téléphone Orange',
                    'Choisissez "Transfert d\'argent"',
                    'Entrez le numéro : +221 77 000 00 00',
                    'Montant : ' . number_format($montant, 0, ',', ' ') . ' FCFA',
                    'Référence : ' . $reference,
                    'Confirmez avec votre code secret',
                ],
                'reference'   => $reference,
                'numero'      => '+221 77 000 00 00',
                'nom_compte'  => 'Louwass SN',
            ],
            'wave' => [
                'etapes' => [
                    'Ouvrez l\'application Wave',
                    'Appuyez sur "Envoyer"',
                    'Entrez le numéro : +221 77 000 00 00',
                    'Montant : ' . number_format($montant, 0, ',', ' ') . ' FCFA',
                    'Référence dans le message : ' . $reference,
                    'Confirmez le paiement',
                ],
                'reference'  => $reference,
                'numero'     => '+221 77 000 00 00',
                'nom_compte' => 'Louwass SN',
            ],
            'free_money' => [
                'etapes' => [
                    'Composez *555# sur votre téléphone Free',
                    'Choisissez "Transfert"',
                    'Entrez le numéro : +221 77 000 00 00',
                    'Montant : ' . number_format($montant, 0, ',', ' ') . ' FCFA',
                    'Référence : ' . $reference,
                ],
                'reference'  => $reference,
                'numero'     => '+221 77 000 00 00',
                'nom_compte' => 'Louwass SN',
            ],
            default => [
                'reference' => $reference,
                'montant'   => $montant,
            ],
        };
    }
}
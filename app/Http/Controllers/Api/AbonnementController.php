<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Abonnement;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AbonnementController extends Controller
{
    // ── Liste des plans disponibles (public)
    public function plans(): JsonResponse
    {
        $plans = Plan::where('actif', true)
            ->orderBy('ordre')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $plans,
        ]);
    }

    // ── Mon abonnement actuel
    public function monAbonnement(): JsonResponse
    {
        $user = auth()->user();
        $abonnement = $user->abonnementActif;
        $plan = $user->getPlanActif();

        // Compter les annonces actives
        $annoncesActives = $user->annonces()
            ->whereNotIn('statut', ['expire', 'suspendu'])
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'abonnement' => $abonnement,
                'plan' => $plan,
                'usage' => [
                    'annonces_actives' => $annoncesActives,
                    'max_annonces' => $plan->max_annonces,
                    'max_photos' => $plan->max_photos,
                    'sponsorings_offerts' => $plan->sponsorings_offerts,
                    'reduction_sponsoring' => $plan->reduction_sponsoring,
                ],
            ],
        ]);
    }

    // ── Souscrire à un plan
    public function souscrire(Request $request): JsonResponse
    {
        $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'methode_paiement' => 'nullable|string',
            'reference_paiement' => 'nullable|string',
        ]);

        $user = auth()->user();
        $plan = Plan::findOrFail($request->plan_id);

        // Vérifier si déjà un abonnement actif
        $abonnementActif = $user->abonnementActif;
        if ($abonnementActif) {
            // Annuler l'ancien
            $abonnementActif->update([
                'statut' => 'annule',
                'annule_le' => now(),
            ]);
        }

        $debut = Carbon::today();
        $fin = $debut->copy()->addMonth();

        $abonnement = Abonnement::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'debut' => $debut,
            'fin' => $fin,
            'statut' => $plan->prix > 0 ? 'actif' : 'actif',
            'methode_paiement' => $request->methode_paiement,
            'reference_paiement' => $request->reference_paiement,
            'montant_paye' => $plan->prix,
        ]);

        $abonnement->load('plan');

        return response()->json([
            'success' => true,
            'message' => "Abonnement {$plan->nom} activé avec succès",
            'data' => $abonnement,
        ], 201);
    }

    // ── Annuler mon abonnement
    public function annuler(): JsonResponse
    {
        $user = auth()->user();
        $abonnement = $user->abonnementActif;

        if (!$abonnement) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun abonnement actif',
            ], 404);
        }

        $abonnement->update([
            'statut' => 'annule',
            'annule_le' => now(),
            'renouvellement_auto' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Abonnement annulé. Vous repasserez au plan Essentiel à la fin de la période.',
        ]);
    }

    // ── Offrir un essai Pro (admin) — pour la stratégie de lancement
    public function offrirEssai(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'duree_mois' => 'nullable|integer|min:1|max:12',
            'tous' => 'nullable|boolean',
        ]);

        $planPro = Plan::where('slug', 'pro')->first();
        $dureeMois = $request->duree_mois ?? 3;

        if ($request->tous) {
            // Offrir à tous les propriétaires et agences sans abonnement actif
            $users = User::whereIn('role', ['proprietaire', 'agence'])
                ->whereDoesntHave('abonnements', function ($q) {
                    $q->whereIn('statut', ['actif', 'essai'])
                      ->where('fin', '>=', now()->toDateString());
                })
                ->get();

            $count = 0;
            foreach ($users as $user) {
                Abonnement::create([
                    'user_id' => $user->id,
                    'plan_id' => $planPro->id,
                    'debut' => Carbon::today(),
                    'fin' => Carbon::today()->addMonths($dureeMois),
                    'statut' => 'essai',
                    'montant_paye' => 0,
                ]);
                $count++;
            }

            return response()->json([
                'success' => true,
                'message' => "Essai Pro offert à {$count} utilisateurs pour {$dureeMois} mois",
            ]);
        }

        if ($request->user_id) {
            $user = User::findOrFail($request->user_id);

            Abonnement::create([
                'user_id' => $user->id,
                'plan_id' => $planPro->id,
                'debut' => Carbon::today(),
                'fin' => Carbon::today()->addMonths($dureeMois),
                'statut' => 'essai',
                'montant_paye' => 0,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Essai Pro offert à {$user->nom} pour {$dureeMois} mois",
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Précisez user_id ou tous=true',
        ], 422);
    }
}

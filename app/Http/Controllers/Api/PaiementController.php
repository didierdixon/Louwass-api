<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Abonnement;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PaiementController extends Controller
{
    private string $apiUrl = 'https://paytech.sn/api/payment/request-payment';

    // ── Initier un paiement pour un abonnement
    public function initierPaiementAbonnement(Request $request): JsonResponse
    {
        $request->validate([
            'plan_id' => 'required|exists:plans,id',
        ]);

        $user = auth()->user();
        $plan = Plan::findOrFail($request->plan_id);

        if ($plan->prix <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Ce plan est gratuit, pas besoin de paiement',
            ], 422);
        }

        $ref = 'ABO-' . $user->id . '-' . $plan->id . '-' . time();

        $response = Http::withHeaders([
            'API_KEY' => env('PAYTECH_API_KEY'),
            'API_SECRET' => env('PAYTECH_API_SECRET'),
        ])->post($this->apiUrl, [
            'item_name' => "Abonnement {$plan->nom} - Louwass",
            'item_price' => $plan->prix,
            'currency' => env('PAYTECH_CURRENCY', 'XOF'),
            'ref_command' => $ref,
            'command_name' => "Abonnement {$plan->nom}",
            'env' => env('PAYTECH_ENV', 'test'),
            'ipn_url' => env('PAYTECH_IPN_URL'),
            'success_url' => env('PAYTECH_SUCCESS_URL') . '?ref=' . $ref,
            'cancel_url' => env('PAYTECH_CANCEL_URL') . '?ref=' . $ref,
            'custom_field' => json_encode([
                'type' => 'abonnement',
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'ref' => $ref,
            ]),
        ]);

        $data = $response->json();

        if (isset($data['success']) && $data['success'] == 1) {
            return response()->json([
                'success' => true,
                'message' => 'Paiement initié',
                'data' => [
                    'redirect_url' => $data['redirect_url'],
                    'token' => $data['token'],
                    'ref' => $ref,
                ],
            ]);
        }

        Log::error('PayTech error', ['response' => $data]);

        return response()->json([
            'success' => false,
            'message' => 'Erreur lors de l\'initialisation du paiement',
            'errors' => $data,
        ], 500);
    }

    // ── Initier un paiement pour un sponsoring
    public function initierPaiementSponsoring(Request $request): JsonResponse
    {
        $request->validate([
            'annonce_id' => 'required|exists:annonces,id',
            'formule' => 'required|in:starter,pro,premium',
        ]);

        $user = auth()->user();

        $tarifs = [
            'starter' => 5000,
            'pro' => 9000,
            'premium' => 15000,
        ];

        $montant = $tarifs[$request->formule];
        $ref = 'SPO-' . $user->id . '-' . $request->annonce_id . '-' . time();

        $response = Http::withHeaders([
            'API_KEY' => env('PAYTECH_API_KEY'),
            'API_SECRET' => env('PAYTECH_API_SECRET'),
        ])->post($this->apiUrl, [
            'item_name' => "Sponsoring {$request->formule} - Louwass",
            'item_price' => $montant,
            'currency' => env('PAYTECH_CURRENCY', 'XOF'),
            'ref_command' => $ref,
            'command_name' => "Sponsoring {$request->formule}",
            'env' => env('PAYTECH_ENV', 'test'),
            'ipn_url' => env('PAYTECH_IPN_URL'),
            'success_url' => env('PAYTECH_SUCCESS_URL') . '?ref=' . $ref,
            'cancel_url' => env('PAYTECH_CANCEL_URL') . '?ref=' . $ref,
            'custom_field' => json_encode([
                'type' => 'sponsoring',
                'user_id' => $user->id,
                'annonce_id' => $request->annonce_id,
                'formule' => $request->formule,
                'ref' => $ref,
            ]),
        ]);

        $data = $response->json();

        if (isset($data['success']) && $data['success'] == 1) {
            return response()->json([
                'success' => true,
                'message' => 'Paiement initié',
                'data' => [
                    'redirect_url' => $data['redirect_url'],
                    'token' => $data['token'],
                    'ref' => $ref,
                ],
            ]);
        }

        Log::error('PayTech sponsoring error', ['response' => $data]);

        return response()->json([
            'success' => false,
            'message' => 'Erreur lors de l\'initialisation du paiement',
        ], 500);
    }

    // ── IPN (Instant Payment Notification) - appelé par PayTech après paiement
    public function ipn(Request $request): JsonResponse
    {
        Log::info('PayTech IPN received', $request->all());

        $typePayment = $request->input('type_payment');
        $refCommand = $request->input('ref_command');
        $customField = json_decode($request->input('custom_field'), true);
        $paymentMethod = $request->input('payment_method');

        if (!$customField || !$refCommand) {
            return response()->json(['success' => false, 'message' => 'Données manquantes'], 400);
        }

        $type = $customField['type'] ?? null;

        if ($type === 'abonnement') {
            return $this->traiterAbonnement($customField, $refCommand, $paymentMethod);
        }

        if ($type === 'sponsoring') {
            return $this->traiterSponsoring($customField, $refCommand, $paymentMethod);
        }

        return response()->json(['success' => false, 'message' => 'Type inconnu'], 400);
    }

    // ── Traiter un paiement d'abonnement
    private function traiterAbonnement(array $data, string $ref, ?string $paymentMethod): JsonResponse
    {
        $userId = $data['user_id'];
        $planId = $data['plan_id'];

        $user = User::find($userId);
        $plan = Plan::find($planId);

        if (!$user || !$plan) {
            return response()->json(['success' => false, 'message' => 'Utilisateur ou plan introuvable'], 404);
        }

        // Annuler l'ancien abonnement si existant
        $ancien = $user->abonnementActif;
        if ($ancien) {
            $ancien->update(['statut' => 'annule', 'annule_le' => now()]);
        }

        // Créer le nouvel abonnement
        Abonnement::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'debut' => Carbon::today(),
            'fin' => Carbon::today()->addMonth(),
            'statut' => 'actif',
            'methode_paiement' => $paymentMethod ?? 'paytech',
            'reference_paiement' => $ref,
            'montant_paye' => $plan->prix,
        ]);

        Log::info("Abonnement {$plan->nom} activé pour user {$user->id}");

        return response()->json(['success' => true, 'message' => 'Abonnement activé']);
    }

    // ── Traiter un paiement de sponsoring
    private function traiterSponsoring(array $data, string $ref, ?string $paymentMethod): JsonResponse
    {
        $userId = $data['user_id'];
        $annonceId = $data['annonce_id'];
        $formule = $data['formule'];

        $durees = [
            'starter' => 7,
            'pro' => 15,
            'premium' => 30,
        ];

        $tarifs = [
            'starter' => 5000,
            'pro' => 9000,
            'premium' => 15000,
        ];

        $annonce = \App\Models\Annonce::where('id', $annonceId)
            ->where('user_id', $userId)
            ->first();

        if (!$annonce) {
            return response()->json(['success' => false, 'message' => 'Annonce introuvable'], 404);
        }

        // Créer la sponsorisation
        \App\Models\Sponsorisation::create([
            'annonce_id' => $annonce->id,
            'user_id' => $userId,
            'formule' => $formule,
            'montant' => $tarifs[$formule],
            'statut_paiement' => 'paye',
            'methode_paiement' => $paymentMethod ?? 'paytech',
            'reference_paiement' => $ref,
            'debut_le' => Carbon::today(),
            'fin_le' => Carbon::today()->addDays($durees[$formule]),
            'actif' => true,
        ]);

        // Mettre à jour l'annonce
        $annonce->update([
            'sponsorise' => true,
            'sponsorise_jusqu_au' => Carbon::today()->addDays($durees[$formule]),
        ]);

        Log::info("Sponsoring {$formule} activé pour annonce {$annonceId}");

        return response()->json(['success' => true, 'message' => 'Sponsoring activé']);
    }

    // ── Vérifier le statut d'un paiement
    public function verifierStatut(Request $request): JsonResponse
    {
        $ref = $request->input('ref');

        if (!$ref) {
            return response()->json(['success' => false, 'message' => 'Référence manquante'], 422);
        }

        // Vérifier dans les abonnements
        $abonnement = Abonnement::where('reference_paiement', $ref)->first();
        if ($abonnement) {
            return response()->json([
                'success' => true,
                'data' => [
                    'type' => 'abonnement',
                    'statut' => $abonnement->statut,
                    'plan' => $abonnement->plan->nom,
                ],
            ]);
        }

        // Vérifier dans les sponsorisations
        $sponsoring = \App\Models\Sponsorisation::where('reference_paiement', $ref)->first();
        if ($sponsoring) {
            return response()->json([
                'success' => true,
                'data' => [
                    'type' => 'sponsoring',
                    'statut' => $sponsoring->statut_paiement,
                    'formule' => $sponsoring->formule,
                ],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Paiement non trouvé',
        ], 404);
    }
}

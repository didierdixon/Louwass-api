<?php
// app/Http/Controllers/Api/Admin/AdminStatsController.php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Conversation;
use App\Models\User;
use App\Models\Visite;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;


/**
 * @group Administration
 *
 * Routes réservées aux administrateurs
 */
class AdminStatsController extends Controller
{

    use ApiResponse;
    /**
     * Statistiques globales
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "utilisateurs": { "total": 10 },
     *     "annonces": { "total": 5, "actives": 3 }
     *   }
     * }
     * @response 403 { "success": false, "message": "Accès réservé aux admins" }
     */
    // ── GET /api/v1/admin/stats
    public function index(): JsonResponse
    {
        return $this->success([

            // ── Utilisateurs
            'utilisateurs' => [
                'total'        => User::count(),
                'locataires'   => User::where('role', 'locataire')->count(),
                'proprietaires'=> User::where('role', 'proprietaire')->count(),
                'agences'      => User::where('role', 'agence')->count(),
                'admins'       => User::where('role', 'admin')->count(),
                'suspendus'    => User::where('actif', false)->count(),
                'ce_mois'      => User::whereMonth('created_at', now()->month)
                                      ->whereYear('created_at', now()->year)
                                      ->count(),
            ],

            // ── Annonces
            'annonces' => [
                'total'       => Annonce::count(),
                'actives'     => Annonce::where('statut', 'actif')->count(),
                'en_attente'  => Annonce::where('statut', 'en_attente')->count(),
                'louees'      => Annonce::where('statut', 'loue')->count(),
                'vendues'     => Annonce::where('statut', 'vendu')->count(),
                'suspendues'  => Annonce::where('statut', 'suspendu')->count(),
                'sponsorisees'=> Annonce::where('sponsorise', true)->count(),
                'ce_mois'     => Annonce::whereMonth('created_at', now()->month)
                                        ->whereYear('created_at', now()->year)
                                        ->count(),
            ],

            // ── Visites
            'visites' => [
                'total'      => Visite::count(),
                'en_attente' => Visite::where('statut', 'en_attente')->count(),
                'confirmees' => Visite::where('statut', 'confirmee')->count(),
                'terminees'  => Visite::where('statut', 'terminee')->count(),
                'annulees'   => Visite::where('statut', 'annulee')->count(),
            ],

            // ── Messagerie
            'messages' => [
                'conversations' => Conversation::count(),
            ],

            // ── Vues totales
            'vues_totales'    => Annonce::sum('nb_vues'),
            'contacts_totaux' => Annonce::sum('nb_contacts'),

        ], 'Statistiques admin récupérées');
    }
        /**
     * Évolution mensuelle
     *
     * @response 200 { "success": true, "data": { "annee": 2026, "evolution": [] } }
     */

    // ── GET /api/v1/admin/stats/evolution
    // Évolution des inscriptions et annonces par mois
    public function evolution(): JsonResponse
    {
        $mois = collect(range(1, 12))->map(function ($m) {
            return [
                'mois'       => $m,
                'label'      => now()->month($m)->format('M'),
                'users'      => User::whereMonth('created_at', $m)
                                    ->whereYear('created_at', now()->year)
                                    ->count(),
                'annonces'   => Annonce::whereMonth('created_at', $m)
                                       ->whereYear('created_at', now()->year)
                                       ->count(),
            ];
        });

        return $this->success($mois, 'Évolution récupérée');
    }
}
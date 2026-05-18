<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alerte;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlerteController extends Controller
{
    // ── Mes alertes
    public function index(): JsonResponse
    {
        $alertes = auth()->user()->alertes()
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $alertes,
        ]);
    }

    // ── Créer une alerte
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nom' => 'nullable|string|max:100',
            'transaction' => 'nullable|in:location,vente,courte_duree',
            'type_bien' => 'nullable|in:chambre,appartement,studio,maison,villa,bureau,terrain,salle,autre',
            'ville' => 'nullable|string|max:100',
            'quartier' => 'nullable|string|max:100',
            'prix_min' => 'nullable|numeric|min:0',
            'prix_max' => 'nullable|numeric|min:0',
            'chambres_min' => 'nullable|integer|min:0',
            'surface_min' => 'nullable|integer|min:0',
            'email_notif' => 'nullable|boolean',
        ]);

        // Limite à 5 alertes par utilisateur
        if (auth()->user()->alertes()->count() >= 5) {
            return response()->json([
                'success' => false,
                'message' => 'Vous avez atteint la limite de 5 alertes.',
            ], 422);
        }

        $alerte = Alerte::create([
            'user_id' => auth()->id(),
            ...$request->only([
                'nom', 'transaction', 'type_bien', 'ville', 'quartier',
                'prix_min', 'prix_max', 'chambres_min', 'surface_min', 'email_notif',
            ]),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Alerte créée avec succès',
            'data' => $alerte,
        ], 201);
    }

    // ── Modifier une alerte
    public function update(Request $request, string $id): JsonResponse
    {
        $alerte = auth()->user()->alertes()->findOrFail($id);

        $request->validate([
            'nom' => 'nullable|string|max:100',
            'transaction' => 'nullable|in:location,vente,courte_duree',
            'type_bien' => 'nullable|in:chambre,appartement,studio,maison,villa,bureau,terrain,salle,autre',
            'ville' => 'nullable|string|max:100',
            'quartier' => 'nullable|string|max:100',
            'prix_min' => 'nullable|numeric|min:0',
            'prix_max' => 'nullable|numeric|min:0',
            'chambres_min' => 'nullable|integer|min:0',
            'surface_min' => 'nullable|integer|min:0',
            'actif' => 'nullable|boolean',
            'email_notif' => 'nullable|boolean',
        ]);

        $alerte->update($request->only([
            'nom', 'transaction', 'type_bien', 'ville', 'quartier',
            'prix_min', 'prix_max', 'chambres_min', 'surface_min',
            'actif', 'email_notif',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Alerte mise à jour',
            'data' => $alerte,
        ]);
    }

    // ── Supprimer une alerte
    public function destroy(string $id): JsonResponse
    {
        $alerte = auth()->user()->alertes()->findOrFail($id);
        $alerte->delete();

        return response()->json([
            'success' => true,
            'message' => 'Alerte supprimée',
        ]);
    }

    // ── Activer/Désactiver
    public function toggle(string $id): JsonResponse
    {
        $alerte = auth()->user()->alertes()->findOrFail($id);
        $alerte->update(['actif' => !$alerte->actif]);

        return response()->json([
            'success' => true,
            'message' => $alerte->actif ? 'Alerte activée' : 'Alerte désactivée',
            'data' => $alerte,
        ]);
    }
}

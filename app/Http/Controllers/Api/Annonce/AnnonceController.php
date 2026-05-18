<?php
// app/Http/Controllers/Api/Annonce/AnnonceController.php

namespace App\Http\Controllers\Api\Annonce;

use App\Http\Controllers\Controller;
use App\Http\Requests\Annonce\StoreAnnonceRequest;
use App\Http\Requests\Annonce\UpdateAnnonceRequest;
use App\Http\Resources\AnnonceDetailResource;
use App\Http\Resources\AnnonceResource;
use App\Models\Annonce;
use App\Models\PhotoAnnonce;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * @group Annonces
 *
 * Gestion des annonces immobilières
 */

class AnnonceController extends Controller
{
    use ApiResponse;
    /**
     * Lister les annonces
     *
     * @unauthenticated
     * @queryParam type string Type de bien. Example: villa
     * @queryParam transaction string Type de transaction. Example: location
     * @queryParam ville string Ville. Example: Dakar
     * @queryParam prix_min number Prix minimum. Example: 100000
     * @queryParam prix_max number Prix maximum. Example: 1000000
     * @queryParam chambres integer Nombre de chambres minimum. Example: 3
     * @queryParam meuble boolean Meublé. Example: true
     * @queryParam q string Mot-clé. Example: villa piscine
     * @queryParam per_page integer Résultats par page. Example: 15
     *
     * @response 200 {
     *   "success": true,
     *   "data": [],
     *   "pagination": { "total": 10, "per_page": 15, "current_page": 1 }
     * }
     */
    // ── GET /api/v1/annonces
    public function index(Request $request): JsonResponse
    {
        $query = Annonce::with(['quartier', 'photos'])
                        ->actif();

        // ── Filtres
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('transaction')) {
            $query->where('transaction', $request->transaction);
        }
        if ($request->filled('ville')) {
            $query->where('ville', 'like', '%' . $request->ville . '%');
        }
        if ($request->filled('quartier_id')) {
            $query->where('quartier_id', $request->quartier_id);
        }
if ($request->filled('proprietaire_id')) {
    $query->where('user_id', $request->proprietaire_id);
}
        if ($request->filled('prix_min')) {
            $query->where('prix', '>=', $request->prix_min);
        }
        if ($request->filled('prix_max')) {
            $query->where('prix', '<=', $request->prix_max);
        }
        if ($request->filled('chambres')) {
            $query->where('chambres', '>=', $request->chambres);
        }
        if ($request->filled('surface_min')) {
            $query->where('surface', '>=', $request->surface_min);
        }
        if ($request->boolean('meuble')) {
            $query->where('meuble', true);
        }
        if ($request->boolean('parking')) {
            $query->where('parking', true);
        }
        if ($request->boolean('piscine')) {
            $query->where('piscine', true);
        }
        if ($request->boolean('climatisation')) {
            $query->where('climatisation', true);
        }
        if ($request->boolean('sponsorise')) {
            $query->sponsorie();
        }
        if ($request->boolean('nouveau')) {
            $query->where('created_at', '>=', now()->subDays(7));
        }

        // ── Recherche par mot-clé
        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('titre', 'like', '%' . $request->q . '%')
                  ->orWhere('description', 'like', '%' . $request->q . '%')
                  ->orWhere('adresse', 'like', '%' . $request->q . '%');
            });
        }

        // ── Tri
        match ($request->tri ?? 'recent') {
            'prix_asc'     => $query->orderBy('prix', 'asc'),
            'prix_desc'    => $query->orderBy('prix', 'desc'),
            'surface_desc' => $query->orderBy('surface', 'desc'),
            default        => $query->orderBy('sponsorise', 'desc')
                                    ->orderBy('created_at', 'desc'),
        };

        $annonces = $query->paginate($request->per_page ?? 15);

        return $this->paginated(
            $annonces->through(fn($a) => new AnnonceResource($a)),
            'Annonces récupérées'
        );
    }
        /**
     * Créer une annonce
     *
     * @bodyParam titre string required Titre. Example: Belle villa Almadies
     * @bodyParam type string required Type de bien. Example: villa
     * @bodyParam transaction string required Transaction. Example: location
     * @bodyParam prix number required Prix. Example: 800000
     * @bodyParam ville string required Ville. Example: Dakar
     * @bodyParam description string Description. Example: Magnifique villa...
     * @bodyParam chambres integer Nombre de chambres. Example: 5
     * @bodyParam surface integer Surface en m². Example: 300
     * @bodyParam meuble boolean Meublé. Example: true
     * @bodyParam parking boolean Parking. Example: true
     *
     * @response 201 { "success": true, "message": "Annonce créée" }
     * @response 403 { "success": false, "message": "Non autorisé" }
     */

    // ── POST /api/v1/annonces
    public function store(StoreAnnonceRequest $request): JsonResponse
    {
$data = $request->except('photos', 'quartier');
// ── Vérification limite du plan
        $user = auth()->user();
        $plan = $user->getPlanActif();
        $annoncesActives = $user->annonces()
            ->whereNotIn('statut', ['expire', 'suspendu'])
            ->count();

        if ($annoncesActives >= $plan->max_annonces) {
            return response()->json([
                'success' => false,
                'message' => "Vous avez atteint la limite de {$plan->max_annonces} annonces pour votre plan {$plan->nom}. Passez au plan supérieur pour publier plus.",
            ], 403);
        }

// ── Auto-création du quartier si nom fourni sans quartier_id
if (!$request->filled('quartier_id') && $request->filled('quartier')) {
    $nomQuartier = trim($request->quartier);
    $quartier = \App\Models\Quartier::firstOrCreate(
        ['nom' => $nomQuartier],
        [
            'slug'  => \Illuminate\Support\Str::slug($nomQuartier),
            'ville' => $request->ville ?? 'Dakar',
        ]
    );
    $data['quartier_id'] = $quartier->id;
}

$annonce = Annonce::create([
    ...$data,
    'user_id' => auth()->id() ?? 1,
    'statut'  => 'en_attente',
    'telephone_contact' => $request->telephone_contact
                        ?? auth()->user()?->telephone,
    'whatsapp_contact'  => $request->whatsapp_contact
                        ?? auth()->user()?->whatsapp,
    'nom_proprietaire'  => $request->nom_proprietaire
                        ?? (auth()->user() ? auth()->user()->prenom . ' ' . auth()->user()->nom : 'Anonyme'),
]);


        // ── Upload photos
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $index => $photo) {
                $path = $photo->store('annonces/' . $annonce->id, 'public');

                PhotoAnnonce::create([
                    'annonce_id' => $annonce->id,
                    'url'        => Storage::url($path),
                    'type'       => 'photo',
                    'principale' => $index === 0, // La 1ère photo est principale
                    'ordre'      => $index,
                ]);
            }
        }

        $annonce->load(['quartier', 'photos', 'user']);

        return $this->created(
            new AnnonceDetailResource($annonce),
            'Annonce créée avec succès. En attente de validation.'
        );
    }
     /**
     * Détail d'une annonce
     *
     * @unauthenticated
     * @urlParam id integer required ID de l'annonce. Example: 1
     *
     * @response 200 { "success": true, "data": {} }
     * @response 404 { "success": false, "message": "Introuvable" }
     */

    // ── GET /api/v1/annonces/{id}
    public function show(string $id): JsonResponse
    {
        $annonce = Annonce::with(['quartier', 'photos', 'user'])
                          ->where('id', $id)
                          ->orWhere('slug', $id)
                          ->first();

        if (!$annonce) {
            return $this->notFound('Annonce introuvable');
        }

        // Incrémenter les vues
        $annonce->increment('nb_vues');

        return $this->success(
            new AnnonceDetailResource($annonce),
            'Annonce récupérée'
        );
    }
        /**
     * Modifier une annonce
     *
     * @urlParam annonce integer required ID de l'annonce. Example: 1
     * @response 200 { "success": true, "message": "Annonce modifiée" }
     * @response 403 { "success": false, "message": "Non autorisé" }
     */

    // ── PUT /api/v1/annonces/{id}
    public function update(UpdateAnnonceRequest $request, Annonce $annonce): JsonResponse
{
    if ($annonce->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
        return $this->forbidden('Vous ne pouvez pas modifier cette annonce');
    }

    $data = $request->except('photos', 'quartier');

    // ── Auto-création du quartier si nom fourni sans quartier_id
    if (!$request->filled('quartier_id') && $request->filled('quartier')) {
        $nomQuartier = trim($request->quartier);
        $quartier = \App\Models\Quartier::firstOrCreate(
            ['nom' => $nomQuartier],
            [
                'slug'  => \Illuminate\Support\Str::slug($nomQuartier),
                'ville' => $request->ville ?? $annonce->ville ?? 'Dakar',
            ]
        );
        $data['quartier_id'] = $quartier->id;
    }

    $annonce->update($data);
    $annonce->load(['quartier', 'photos', 'user']);
    return $this->success(
        new AnnonceDetailResource($annonce),
        'Annonce modifiée avec succès'
    );
}
    /**
     * Supprimer une annonce
     *
     * @urlParam annonce integer required ID de l'annonce. Example: 1
     * @response 200 { "success": true, "message": "Annonce supprimée" }
     * @response 403 { "success": false, "message": "Non autorisé" }
     */
    // ── DELETE /api/v1/annonces/{id}
    public function destroy(Annonce $annonce): JsonResponse
    {
        if ($annonce->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return $this->forbidden('Vous ne pouvez pas supprimer cette annonce');
        }

        $annonce->delete();

        return $this->noContent('Annonce supprimée avec succès');
    }

    // ── PATCH /api/v1/annonces/{id}/statut
    public function updateStatut(Request $request, Annonce $annonce): JsonResponse
    {
        $request->validate([
            'statut' => ['required', 'in:actif,loue,vendu,suspendu,expire'],
        ]);

        if ($annonce->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return $this->forbidden('Action non autorisée');
        }

        $annonce->update(['statut' => $request->statut]);

        return $this->success(
            ['statut' => $annonce->statut],
            'Statut mis à jour'
        );
    }

    // ── GET /api/v1/annonces/{id}/similaires
    public function similaires(Annonce $annonce): JsonResponse
    {
        $similaires = Annonce::with(['quartier', 'photos'])
            ->actif()
            ->where('id', '!=', $annonce->id)
            ->where('type', $annonce->type)
            ->where('transaction', $annonce->transaction)
            ->where('ville', $annonce->ville)
            ->whereBetween('prix', [
                $annonce->prix * 0.7,
                $annonce->prix * 1.3,
            ])
            ->limit(6)
            ->get();

        return $this->success(
            AnnonceResource::collection($similaires),
            'Annonces similaires'
        );
    }
}

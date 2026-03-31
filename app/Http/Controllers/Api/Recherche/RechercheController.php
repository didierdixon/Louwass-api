<?php
// app/Http/Controllers/Api/Recherche/RechercheController.php

namespace App\Http\Controllers\Api\Recherche;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnonceResource;
use App\Models\AlerteRecherche;
use App\Models\Annonce;
use App\Models\Quartier;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Agence;
use App\Models\ArticleBlog;


class RechercheController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/recherche
    // Recherche avancée avec tous les filtres
    public function index(Request $request): JsonResponse
    {
        $query = Annonce::with(['quartier', 'photos'])
                        ->actif();

        // ── Filtre mot-clé
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($query) use ($q) {
                $query->where('titre', 'like', "%{$q}%")
                      ->orWhere('description', 'like', "%{$q}%")
                      ->orWhere('adresse', 'like', "%{$q}%")
                      ->orWhereHas('quartier', fn($q2) =>
                            $q2->where('nom', 'like', "%{$q}%")
                      );
            });
        }

        // ── Filtre transaction
        if ($request->filled('transaction')) {
            $query->where('transaction', $request->transaction);
        }

        // ── Filtre type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // ── Filtre ville
        if ($request->filled('ville')) {
            $query->where('ville', 'like', '%' . $request->ville . '%');
        }

        // ── Filtre quartier
        if ($request->filled('quartier')) {
            $query->whereHas('quartier', fn($q) =>
                $q->where('nom', 'like', '%' . $request->quartier . '%')
            );
        }

        // ── Filtre prix
        if ($request->filled('prix_min')) {
            $query->where('prix', '>=', $request->prix_min);
        }
        if ($request->filled('prix_max')) {
            $query->where('prix', '<=', $request->prix_max);
        }

        // ── Filtre chambres
        if ($request->filled('chambres')) {
            $query->where('chambres', '>=', $request->chambres);
        }

        // ── Filtre salles de bain
        if ($request->filled('sdb')) {
            $query->where('salles_de_bain', '>=', $request->sdb);
        }

        // ── Filtre surface
        if ($request->filled('surface_min')) {
            $query->where('surface', '>=', $request->surface_min);
        }
        if ($request->filled('surface_max')) {
            $query->where('surface', '<=', $request->surface_max);
        }

        // ── Filtres équipements
        $equipements = [
            'meuble', 'parking', 'piscine', 'climatisation',
            'gardien', 'wifi', 'terrasse', 'ascenseur',
            'cuisine_equipee', 'balcon'
        ];

        foreach ($equipements as $eq) {
            if ($request->boolean($eq)) {
                $query->where($eq, true);
            }
        }

        // ── Filtre nouveau (7 derniers jours)
        if ($request->boolean('nouveau')) {
            $query->where('created_at', '>=', now()->subDays(7));
        }

        // ── Filtre sponsorisé
        if ($request->boolean('sponsorise')) {
            $query->sponsorie();
        }

        // ── Recherche géographique (par rayon GPS)
        if ($request->filled('lat') && $request->filled('lng')) {
            $lat    = $request->lat;
            $lng    = $request->lng;
            $rayon  = $request->rayon ?? 5; // km par défaut

            $query->selectRaw("
                *,
                (6371 * acos(
                    cos(radians(?)) *
                    cos(radians(latitude)) *
                    cos(radians(longitude) - radians(?)) +
                    sin(radians(?)) *
                    sin(radians(latitude))
                )) AS distance
            ", [$lat, $lng, $lat])
            ->having('distance', '<=', $rayon)
            ->orderBy('distance');
        }

        // ── Tri
        if (!($request->filled('lat') && $request->filled('lng'))) {
            match ($request->tri ?? 'recent') {
                'prix_asc'     => $query->orderBy('prix', 'asc'),
                'prix_desc'    => $query->orderBy('prix', 'desc'),
                'surface_desc' => $query->orderBy('surface', 'desc'),
                'vues'         => $query->orderBy('nb_vues', 'desc'),
                default        => $query->orderBy('sponsorise', 'desc')
                                        ->orderBy('created_at', 'desc'),
            };
        }

        $annonces = $query->paginate($request->per_page ?? 15);

        return $this->paginated(
            $annonces->through(fn($a) => new AnnonceResource($a)),
            'Résultats de recherche'
        );
    }

    // ── GET /api/v1/recherche/suggestions
    // Auto-complétion pour la barre de recherche
    public function suggestions(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'min:2'],
        ]);

        $q = $request->q;

        // ── Quartiers correspondants
        $quartiers = Quartier::where('nom', 'like', "%{$q}%")
                             ->where('actif', true)
                             ->limit(5)
                             ->get(['id', 'nom', 'ville'])
                             ->map(fn($qt) => [
                                 'type'  => 'quartier',
                                 'id'    => $qt->id,
                                 'label' => $qt->nom . ', ' . $qt->ville,
                             ]);

        // ── Villes correspondantes
        $villes = Annonce::actif()
                         ->where('ville', 'like', "%{$q}%")
                         ->distinct()
                         ->limit(3)
                         ->pluck('ville')
                         ->map(fn($v) => [
                             'type'  => 'ville',
                             'label' => $v,
                         ]);

        // ── Annonces correspondantes
        $annonces = Annonce::actif()
                           ->where('titre', 'like', "%{$q}%")
                           ->limit(5)
                           ->get(['id', 'titre', 'type', 'ville'])
                           ->map(fn($a) => [
                               'type'  => 'annonce',
                               'id'    => $a->id,
                               'label' => $a->titre,
                               'sous'  => $a->type . ' · ' . $a->ville,
                           ]);

        return $this->success([
            'quartiers' => $quartiers,
            'villes'    => $villes,
            'annonces'  => $annonces,
        ], 'Suggestions récupérées');
    }

    // ── GET /api/v1/recherche/carte
    // Annonces avec coordonnées GPS pour la carte
    public function carte(Request $request): JsonResponse
    {
        $query = Annonce::actif()
                        ->whereNotNull('latitude')
                        ->whereNotNull('longitude');

        // ── Filtres basiques
        if ($request->filled('transaction')) {
            $query->where('transaction', $request->transaction);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('prix_min')) {
            $query->where('prix', '>=', $request->prix_min);
        }
        if ($request->filled('prix_max')) {
            $query->where('prix', '<=', $request->prix_max);
        }

        // ── Limiter la zone de la carte (bounding box)
        if ($request->filled('lat_min') && $request->filled('lat_max')
            && $request->filled('lng_min') && $request->filled('lng_max')) {
            $query->whereBetween('latitude',  [$request->lat_min, $request->lat_max])
                  ->whereBetween('longitude', [$request->lng_min, $request->lng_max]);
        }

        $annonces = $query->limit(200)->get();

        // ── Format léger pour la carte
        $markers = $annonces->map(fn($a) => [
            'id'          => $a->id,
            'titre'       => $a->titre,
            'prix'        => $a->prix,
            'transaction' => $a->transaction,
            'type'        => $a->type,
            'lat'         => $a->latitude,
            'lng'         => $a->longitude,
            'quartier'    => $a->quartier?->nom,
            'sponsorise'  => $a->sponsorise,
        ]);

        return $this->success([
            'total'   => $markers->count(),
            'markers' => $markers,
        ], 'Marqueurs carte récupérés');
    }

    // ── POST /api/v1/recherche/alertes
    // Créer une alerte de recherche
    public function storeAlerte(Request $request): JsonResponse
    {
        $request->validate([
            'nom'          => ['nullable', 'string', 'max:100'],
            'ville'        => ['nullable', 'string'],
            'quartier'     => ['nullable', 'string'],
            'type'         => ['nullable', 'in:chambre,appartement,studio,maison,villa,bureau,terrain'],
            'transaction'  => ['nullable', 'in:location,vente'],
            'prix_min'     => ['nullable', 'numeric', 'min:0'],
            'prix_max'     => ['nullable', 'numeric', 'min:0'],
            'chambres_min' => ['nullable', 'integer', 'min:0'],
            'surface_min'  => ['nullable', 'integer', 'min:0'],
        ]);

        // ── Max 5 alertes par utilisateur
        $nbAlertes = AlerteRecherche::where('user_id', auth()->id())->count();

        if ($nbAlertes >= 5) {
            return $this->error(
                'Vous avez atteint le maximum de 5 alertes de recherche',
                400
            );
        }

        $alerte = AlerteRecherche::create([
            ...$request->all(),
            'user_id' => auth()->id(),
            'nom'     => $request->nom ?? 'Alerte ' . ($nbAlertes + 1),
        ]);

        return $this->created($alerte, 'Alerte de recherche créée');
    }

    // ── GET /api/v1/recherche/alertes
    // Lister ses alertes de recherche
    public function indexAlertes(): JsonResponse
    {
        $alertes = AlerteRecherche::where('user_id', auth()->id())
                                  ->orderBy('created_at', 'desc')
                                  ->get();

        return $this->success($alertes, 'Alertes récupérées');
    }

    // ── DELETE /api/v1/recherche/alertes/{id}
    // Supprimer une alerte
    public function destroyAlerte(int $id): JsonResponse
    {
        $alerte = AlerteRecherche::where('id', $id)
                                 ->where('user_id', auth()->id())
                                 ->first();

        if (!$alerte) {
            return $this->notFound('Alerte introuvable');
        }

        $alerte->delete();

        return $this->noContent('Alerte supprimée');
    }

    // ── GET /api/v1/recherche/global
// Rechercher partout en une seule requête
public function global(Request $request): JsonResponse
{
    $request->validate([
        'q'       => ['required', 'string', 'min:2', 'max:100'],
        'limite'  => ['nullable', 'integer', 'min:1', 'max:20'],
    ]);

    $q      = $request->q;
    $limite = $request->limite ?? 5;

    // ── Annonces
    $annonces = Annonce::actif()
        ->with(['quartier', 'photos'])
        ->where(function ($query) use ($q) {
            $query->where('titre', 'like', "%{$q}%")
                  ->orWhere('description', 'like', "%{$q}%")
                  ->orWhere('adresse', 'like', "%{$q}%")
                  ->orWhereHas('quartier', fn($qq) =>
                      $qq->where('nom', 'like', "%{$q}%")
                  );
        })
        ->orderBy('sponsorise', 'desc')
        ->orderBy('created_at', 'desc')
        ->limit($limite)
        ->get()
        ->map(fn($a) => [
            'type'        => 'annonce',
            'id'          => $a->id,
            'titre'       => $a->titre,
            'prix'        => $a->prix,
            'transaction' => $a->transaction,
            'bien_type'   => $a->type,
            'ville'       => $a->ville,
            'quartier'    => $a->quartier?->nom,
            'photo'       => $a->photos
                               ->where('principale', true)
                               ->first()?->url,
            'sponsorise'  => $a->sponsorise,
            'url'         => "/annonces/{$a->id}",
        ]);

    // ── Quartiers
    $quartiers = Quartier::where('actif', true)
        ->where('nom', 'like', "%{$q}%")
        ->limit($limite)
        ->get()
        ->map(fn($qt) => [
            'type'                => 'quartier',
            'id'                  => $qt->id,
            'titre'               => $qt->nom . ', ' . $qt->ville,
            'ville'               => $qt->ville,
            'nb_annonces'         => $qt->annonces()->actif()->count(),
            'prix_moyen_location' => $qt->prix_moyen_location,
            'url'                 => "/quartiers/{$qt->slug}",
        ]);

    // ── Articles blog
    $articles = ArticleBlog::publie()
        ->with('categorie')
        ->where(function ($query) use ($q) {
            $query->where('titre', 'like', "%{$q}%")
                  ->orWhere('extrait', 'like', "%{$q}%")
                  ->orWhere('mots_cles', 'like', "%{$q}%");
        })
        ->limit($limite)
        ->get()
        ->map(fn($a) => [
            'type'       => 'article',
            'id'         => $a->id,
            'titre'      => $a->titre,
            'extrait'    => $a->extrait,
            'categorie'  => $a->categorie?->nom,
            'image'      => $a->image_couverture,
            'url'        => "/blog/{$a->slug}",
        ]);

    // ── Agences
    $agences = Agence::actif()
        ->where(function ($query) use ($q) {
            $query->where('nom', 'like', "%{$q}%")
                  ->orWhere('ville', 'like', "%{$q}%")
                  ->orWhere('quartier', 'like', "%{$q}%");
        })
        ->limit($limite)
        ->get()
        ->map(fn($ag) => [
            'type'         => 'agence',
            'id'           => $ag->id,
            'titre'        => $ag->nom,
            'ville'        => $ag->ville,
            'note_moyenne' => $ag->note_moyenne,
            'nb_annonces'  => $ag->nb_annonces,
            'logo'         => $ag->logo,
            'url'          => "/agences/{$ag->id}",
        ]);

    // ── Total résultats
    $total = $annonces->count()
           + $quartiers->count()
           + $articles->count()
           + $agences->count();

    return $this->success([
        'requete'   => $q,
        'total'     => $total,
        'resultats' => [
            'annonces'  => [
                'total'  => $annonces->count(),
                'items'  => $annonces,
            ],
            'quartiers' => [
                'total'  => $quartiers->count(),
                'items'  => $quartiers,
            ],
            'articles'  => [
                'total'  => $articles->count(),
                'items'  => $articles,
            ],
            'agences'   => [
                'total'  => $agences->count(),
                'items'  => $agences,
            ],
        ],
    ], "Résultats pour \"{$q}\"");
}
}


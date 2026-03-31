<?php
// app/Http/Controllers/Api/Geo/GeoController.php

namespace App\Http\Controllers\Api\Geo;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnonceResource;
use App\Http\Resources\QuartierResource;
use App\Models\Annonce;
use App\Models\Quartier;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class GeoController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/geo/annonces
    // Annonces proches d'une position GPS
    public function annonces(Request $request): JsonResponse
    {
        $request->validate([
            'lat'         => ['required', 'numeric', 'between:-90,90'],
            'lng'         => ['required', 'numeric', 'between:-180,180'],
            'rayon'       => ['nullable', 'numeric', 'min:0.5', 'max:50'],
            'transaction' => ['nullable', 'in:location,vente'],
            'type'        => ['nullable', 'in:chambre,appartement,studio,maison,villa,bureau,terrain'],
            'prix_max'    => ['nullable', 'numeric', 'min:0'],
        ]);

        $lat   = $request->lat;
        $lng   = $request->lng;
        $rayon = $request->rayon ?? 5; // 5 km par défaut

        // ── Formule Haversine pour calculer la distance
        $annonces = Annonce::actif()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when(
                $request->filled('transaction'),
                fn($q) => $q->where('transaction', $request->transaction)
            )
            ->when(
                $request->filled('type'),
                fn($q) => $q->where('type', $request->type)
            )
            ->when(
                $request->filled('prix_max'),
                fn($q) => $q->where('prix', '<=', $request->prix_max)
            )
            ->selectRaw("
                *,
                ROUND(
                    6371 * acos(
                        cos(radians(?)) *
                        cos(radians(latitude)) *
                        cos(radians(longitude) - radians(?)) +
                        sin(radians(?)) *
                        sin(radians(latitude))
                    ),
                2) AS distance_km
            ", [$lat, $lng, $lat])
            ->having('distance_km', '<=', $rayon)
            ->orderBy('distance_km')
            ->with(['quartier', 'photos'])
            ->paginate($request->per_page ?? 15);

        return $this->success([
            'position' => [
                'lat'   => $lat,
                'lng'   => $lng,
                'rayon' => $rayon,
            ],
            'total'      => $annonces->total(),
            'annonces'   => $annonces->through(fn($a) => [
                'id'          => $a->id,
                'titre'       => $a->titre,
                'prix'        => $a->prix,
                'transaction' => $a->transaction,
                'type'        => $a->type,
                'distance_km' => $a->distance_km,
                'lat'         => $a->latitude,
                'lng'         => $a->longitude,
                'quartier'    => $a->quartier?->nom,
                'ville'       => $a->ville,
                'photo'       => $a->photos
                                   ->where('principale', true)
                                   ->first()?->url,
            ])->items(),
            'pagination' => [
                'total'        => $annonces->total(),
                'per_page'     => $annonces->perPage(),
                'current_page' => $annonces->currentPage(),
                'last_page'    => $annonces->lastPage(),
            ],
        ], 'Annonces proches récupérées');
    }

    // ── GET /api/v1/geo/quartiers
    // Quartiers avec coordonnées GPS
    public function quartiers(Request $request): JsonResponse
    {
        $request->validate([
            'lat'   => ['nullable', 'numeric', 'between:-90,90'],
            'lng'   => ['nullable', 'numeric', 'between:-180,180'],
            'rayon' => ['nullable', 'numeric', 'min:1', 'max:100'],
        ]);

        $query = Quartier::where('actif', true)
                         ->whereNotNull('latitude')
                         ->whereNotNull('longitude');

        // ── Si position fournie → trier par distance
        if ($request->filled('lat') && $request->filled('lng')) {
            $lat   = $request->lat;
            $lng   = $request->lng;
            $rayon = $request->rayon ?? 20;

            $query->selectRaw("
                *,
                ROUND(
                    6371 * acos(
                        cos(radians(?)) *
                        cos(radians(latitude)) *
                        cos(radians(longitude) - radians(?)) +
                        sin(radians(?)) *
                        sin(radians(latitude))
                    ),
                2) AS distance_km
            ", [$lat, $lng, $lat])
            ->having('distance_km', '<=', $rayon)
            ->orderBy('distance_km');
        }

        $quartiers = $query->withCount([
            'annonces as nb_annonces' => fn($q) =>
                $q->where('statut', 'actif')
        ])->get();

        return $this->success(
            $quartiers->map(fn($q) => [
                'id'                  => $q->id,
                'nom'                 => $q->nom,
                'slug'                => $q->slug,
                'ville'               => $q->ville,
                'lat'                 => $q->latitude,
                'lng'                 => $q->longitude,
                'nb_annonces'         => $q->nb_annonces,
                'prix_moyen_location' => $q->prix_moyen_location,
                'prix_moyen_vente'    => $q->prix_moyen_vente,
                'distance_km'         => $q->distance_km ?? null,
            ]),
            'Quartiers récupérés'
        );
    }

    // ── POST /api/v1/geo/geocode
    // Convertir une adresse en coordonnées GPS
    public function geocode(Request $request): JsonResponse
    {
        $request->validate([
            'adresse' => ['required', 'string', 'max:255'],
        ]);

        $adresse = $request->adresse . ', Dakar, Sénégal';

        // ── Appel à l'API Nominatim (OpenStreetMap) — gratuit
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Louwass/1.0 (contact@louwass.sn)',
            ])->get('https://nominatim.openstreetmap.org/search', [
                'q'              => $adresse,
                'format'         => 'json',
                'limit'          => 5,
                'countrycodes'   => 'sn',
                'addressdetails' => 1,
            ]);

            if ($response->failed()) {
                return $this->error('Service de géocodage indisponible', 503);
            }

            $resultats = $response->json();

            if (empty($resultats)) {
                return $this->error(
                    'Adresse introuvable. Essayez avec un quartier ou une ville.',
                    404
                );
            }

            $suggestions = collect($resultats)->map(fn($r) => [
                'adresse_complete' => $r['display_name'],
                'lat'              => (float) $r['lat'],
                'lng'              => (float) $r['lon'],
                'type'             => $r['type'] ?? null,
                'quartier'         => $r['address']['suburb']
                                   ?? $r['address']['neighbourhood']
                                   ?? null,
                'ville'            => $r['address']['city']
                                   ?? $r['address']['town']
                                   ?? 'Dakar',
            ]);

            return $this->success([
                'requete'     => $request->adresse,
                'suggestions' => $suggestions,
            ], 'Résultats de géocodage');

        } catch (\Exception $e) {
            return $this->serverError(
                'Erreur lors du géocodage : ' . $e->getMessage()
            );
        }
    }

    // ── POST /api/v1/geo/reverse
    // Convertir des coordonnées GPS en adresse
    public function reverse(Request $request): JsonResponse
    {
        $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Louwass/1.0 (contact@louwass.sn)',
            ])->get('https://nominatim.openstreetmap.org/reverse', [
                'lat'            => $request->lat,
                'lon'            => $request->lng,
                'format'         => 'json',
                'addressdetails' => 1,
            ]);

            if ($response->failed()) {
                return $this->error('Service de géocodage indisponible', 503);
            }

            $data = $response->json();

            return $this->success([
                'adresse_complete' => $data['display_name'] ?? null,
                'lat'              => $request->lat,
                'lng'              => $request->lng,
                'details'          => [
                    'numero'    => $data['address']['house_number'] ?? null,
                    'rue'       => $data['address']['road'] ?? null,
                    'quartier'  => $data['address']['suburb']
                                ?? $data['address']['neighbourhood']
                                ?? null,
                    'ville'     => $data['address']['city']
                                ?? $data['address']['town']
                                ?? 'Dakar',
                    'pays'      => $data['address']['country'] ?? 'Sénégal',
                    'code_pays' => $data['address']['country_code'] ?? 'sn',
                ],
            ], 'Adresse récupérée');

        } catch (\Exception $e) {
            return $this->serverError(
                'Erreur lors du géocodage inverse'
            );
        }
    }

    // ── GET /api/v1/geo/carte
    // Toutes les annonces pour la carte (format léger)
    public function carte(Request $request): JsonResponse
    {
        $request->validate([
            'transaction' => ['nullable', 'in:location,vente'],
            'type'        => ['nullable', 'in:chambre,appartement,studio,maison,villa,bureau,terrain'],
            'prix_min'    => ['nullable', 'numeric'],
            'prix_max'    => ['nullable', 'numeric'],
            'lat_min'     => ['nullable', 'numeric'],
            'lat_max'     => ['nullable', 'numeric'],
            'lng_min'     => ['nullable', 'numeric'],
            'lng_max'     => ['nullable', 'numeric'],
        ]);

        $annonces = Annonce::actif()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when(
                $request->filled('transaction'),
                fn($q) => $q->where('transaction', $request->transaction)
            )
            ->when(
                $request->filled('type'),
                fn($q) => $q->where('type', $request->type)
            )
            ->when(
                $request->filled('prix_min'),
                fn($q) => $q->where('prix', '>=', $request->prix_min)
            )
            ->when(
                $request->filled('prix_max'),
                fn($q) => $q->where('prix', '<=', $request->prix_max)
            )
            // ── Bounding box (zone visible sur la carte)
            ->when(
                $request->filled('lat_min') && $request->filled('lat_max'),
                fn($q) => $q->whereBetween('latitude', [
                    $request->lat_min,
                    $request->lat_max,
                ])
            )
            ->when(
                $request->filled('lng_min') && $request->filled('lng_max'),
                fn($q) => $q->whereBetween('longitude', [
                    $request->lng_min,
                    $request->lng_max,
                ])
            )
            ->select([
                'id', 'titre', 'prix', 'transaction',
                'type', 'latitude', 'longitude',
                'ville', 'statut', 'sponsorise',
            ])
            ->limit(300)
            ->get();

        return $this->success([
            'total'   => $annonces->count(),
            'markers' => $annonces->map(fn($a) => [
                'id'          => $a->id,
                'titre'       => $a->titre,
                'prix'        => $a->prix,
                'transaction' => $a->transaction,
                'type'        => $a->type,
                'lat'         => $a->latitude,
                'lng'         => $a->longitude,
                'ville'       => $a->ville,
                'sponsorise'  => $a->sponsorise,
            ]),
        ], 'Marqueurs carte récupérés');
    }
}
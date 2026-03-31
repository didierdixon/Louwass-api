<?php
// app/Http/Controllers/Api/Favori/FavoriController.php

namespace App\Http\Controllers\Api\Favori;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnonceResource;
use App\Models\Annonce;
use App\Models\Favori;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/favoris
    // Lister tous les favoris de l'utilisateur connecté
    public function index(Request $request): JsonResponse
    {
        $favoris = Annonce::with(['quartier', 'photos'])
            ->whereHas('favoris', function ($q) {
                $q->where('user_id', auth()->id());
            })
            ->paginate($request->per_page ?? 15);

        return $this->paginated(
            $favoris->through(fn($a) => new AnnonceResource($a)),
            'Favoris récupérés'
        );
    }

    // ── POST /api/v1/favoris/{annonce_id}
    // Ajouter une annonce aux favoris
    public function store(int $annonce_id): JsonResponse
    {
        // Vérifier que l'annonce existe
        $annonce = Annonce::find($annonce_id);

        if (!$annonce) {
            return $this->notFound('Annonce introuvable');
        }

        // Vérifier si déjà en favori
        $existe = Favori::where('user_id', auth()->id())
                        ->where('annonce_id', $annonce_id)
                        ->exists();

        if ($existe) {
            return $this->error('Cette annonce est déjà dans vos favoris', 409);
        }

        // Ajouter aux favoris
        Favori::create([
            'user_id'    => auth()->id(),
            'annonce_id' => $annonce_id,
        ]);

        // Incrémenter le compteur de favoris
        $annonce->increment('nb_favoris');

        return $this->created(null, 'Annonce ajoutée aux favoris');
    }

    // ── DELETE /api/v1/favoris/{annonce_id}
    // Retirer une annonce des favoris
    public function destroy(int $annonce_id): JsonResponse
    {
        $favori = Favori::where('user_id', auth()->id())
                        ->where('annonce_id', $annonce_id)
                        ->first();

        if (!$favori) {
            return $this->notFound('Ce favori n\'existe pas');
        }

        $favori->delete();

        // Décrémenter le compteur
        Annonce::find($annonce_id)?->decrement('nb_favoris');

        return $this->noContent('Annonce retirée des favoris');
    }

    // ── GET /api/v1/favoris/check/{annonce_id}
    // Vérifier si une annonce est en favori
    public function check(int $annonce_id): JsonResponse
    {
        $estEnFavori = Favori::where('user_id', auth()->id())
                             ->where('annonce_id', $annonce_id)
                             ->exists();

        return $this->success([
            'en_favori' => $estEnFavori,
        ], 'Statut favori récupéré');
    }
}
<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    // ── Réponse succès simple
    protected function success(
        mixed $data = null,
        string $message = 'Opération réussie',
        int $code = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $code);
    }

    // ── Réponse succès création (201)
    protected function created(
        mixed $data = null,
        string $message = 'Créé avec succès'
    ): JsonResponse {
        return $this->success($data, $message, 201);
    }

    // ── Réponse succès sans contenu (204)
    protected function noContent(
        string $message = 'Supprimé avec succès'
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
        ], 200);
    }

    // ── Réponse erreur générique
    protected function error(
        string $message = 'Une erreur est survenue',
        int $code = 400,
        mixed $errors = null
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors,
        ], $code);
    }

    // ── Erreur validation (422)
    protected function validationError(
        mixed $errors,
        string $message = 'Données invalides'
    ): JsonResponse {
        return $this->error($message, 422, $errors);
    }

    // ── Erreur non autorisé (401)
    protected function unauthorized(
        string $message = 'Non authentifié'
    ): JsonResponse {
        return $this->error($message, 401);
    }

    // ── Erreur accès interdit (403)
    protected function forbidden(
        string $message = 'Accès refusé'
    ): JsonResponse {
        return $this->error($message, 403);
    }

    // ── Erreur non trouvé (404)
    protected function notFound(
        string $message = 'Ressource introuvable'
    ): JsonResponse {
        return $this->error($message, 404);
    }

    // ── Erreur serveur (500)
    protected function serverError(
        string $message = 'Erreur interne du serveur'
    ): JsonResponse {
        return $this->error($message, 500);
    }

    // ── Réponse paginée
    protected function paginated(
        mixed $data,
        string $message = 'Opération réussie'
    ): JsonResponse {
        return response()->json([
            'success'    => true,
            'message'    => $message,
            'data'       => $data->items(),
            'pagination' => [
                'total'        => $data->total(),
                'per_page'     => $data->perPage(),
                'current_page' => $data->currentPage(),
                'last_page'    => $data->lastPage(),
                'has_more'     => $data->hasMorePages(),
            ],
        ]);
    }
}
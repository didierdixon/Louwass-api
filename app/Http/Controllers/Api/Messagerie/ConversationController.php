<?php
// app/Http/Controllers/Api/Messagerie/ConversationController.php

namespace App\Http\Controllers\Api\Messagerie;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/messages/conversations
    // Lister toutes les conversations de l'utilisateur connecté
    public function index(Request $request): JsonResponse
    {
        $userId = auth()->id();

        $conversations = Conversation::with([
            'locataire',
            'proprietaire',
            'annonce.photos',
        ])
        ->where('locataire_id', $userId)
        ->orWhere('proprietaire_id', $userId)
        ->orderBy('dernier_message_le', 'desc')
        ->paginate($request->per_page ?? 20);

        return $this->paginated(
            $conversations->through(fn($c) => new ConversationResource($c)),
            'Conversations récupérées'
        );
    }

    // ── GET /api/v1/messages/{conversation_id}
    // Lire les messages d'une conversation
    public function show(int $conversationId, Request $request): JsonResponse
    {
        $userId = auth()->id();

        $conversation = Conversation::with([
            'locataire',
            'proprietaire',
            'annonce.photos',
            'messages.expediteur',
        ])
        ->where('id', $conversationId)
        ->where(function ($q) use ($userId) {
            $q->where('locataire_id', $userId)
              ->orWhere('proprietaire_id', $userId);
        })
        ->first();

        if (!$conversation) {
            return $this->notFound('Conversation introuvable');
        }

        // Marquer les messages comme lus
        $conversation->messages()
            ->where('expediteur_id', '!=', $userId)
            ->where('lu', false)
            ->update([
                'lu'    => true,
                'lu_le' => now(),
            ]);

        // Remettre le compteur non lus à 0
        if ($userId === $conversation->locataire_id) {
            $conversation->update(['non_lus_locataire' => 0]);
        } else {
            $conversation->update(['non_lus_proprietaire' => 0]);
        }

        $messages = $conversation->messages()
            ->paginate($request->per_page ?? 30);

        return $this->success([
            'conversation' => new ConversationResource($conversation),
            'messages'     => $messages->through(
                fn($m) => new MessageResource($m)
            )->items(),
            'pagination'   => [
                'total'        => $messages->total(),
                'per_page'     => $messages->perPage(),
                'current_page' => $messages->currentPage(),
                'last_page'    => $messages->lastPage(),
            ],
        ], 'Messages récupérés');
    }

    // ── GET /api/v1/messages/non-lus
    // Compter le total des messages non lus
    public function nonLus(): JsonResponse
    {
        $userId = auth()->id();

        $total = Conversation::where('locataire_id', $userId)
                             ->sum('non_lus_locataire')
               + Conversation::where('proprietaire_id', $userId)
                             ->sum('non_lus_proprietaire');

        return $this->success([
            'total_non_lus' => $total,
        ], 'Messages non lus récupérés');
    }
}
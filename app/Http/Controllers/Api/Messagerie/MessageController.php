<?php
// app/Http/Controllers/Api/Messagerie/MessageController.php

namespace App\Http\Controllers\Api\Messagerie;

use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Models\Annonce;
use App\Models\Conversation;
use App\Models\Message;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Services\EmailService;

class MessageController extends Controller
{
    use ApiResponse;

    // ── POST /api/v1/messages
    // Envoyer un message
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'annonce_id'      => ['required', 'exists:annonces,id'],
            'contenu'         => ['required_without:fichier', 'nullable', 'string', 'max:1000'],
            'fichier'         => ['required_without:contenu', 'nullable', 'file', 'max:5120'],
            'type'            => ['nullable', 'in:texte,image,document'],
        ]);

        $userId  = auth()->id();
        $annonce = Annonce::find($request->annonce_id);

        if (!$annonce) {
            return $this->notFound('Annonce introuvable');
        }

        // Déterminer locataire et propriétaire
        $estProprietaire = $userId === $annonce->user_id;

        $locataireId    = $estProprietaire ? null : $userId;
        $proprietaireId = $annonce->user_id;

        if ($estProprietaire) {
            return $this->error(
                'Vous ne pouvez pas vous envoyer un message sur votre propre annonce',
                400
            );
        }

        // Trouver ou créer la conversation
        $conversation = Conversation::firstOrCreate(
            [
                'locataire_id'    => $locataireId,
                'proprietaire_id' => $proprietaireId,
                'annonce_id'      => $request->annonce_id,
            ]
        );

        // Upload fichier si présent
        $fichierUrl = null;
        $type       = $request->type ?? 'texte';

        if ($request->hasFile('fichier')) {
            $path       = $request->file('fichier')
                                  ->store('messages', 'public');
            $fichierUrl = Storage::url($path);
            $type       = str_contains(
                $request->file('fichier')->getMimeType(), 'image'
            ) ? 'image' : 'document';
        }

        // Créer le message
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'expediteur_id'   => $userId,
            'contenu'         => $request->contenu ?? '',
            'type'            => $type,
            'fichier_url'     => $fichierUrl,
        ]);

        // Mettre à jour la conversation
        $conversation->update([
            'dernier_message'    => $request->contenu ?? '📎 Fichier joint',
            'dernier_message_le' => now(),
            // Incrémenter les non lus du destinataire
            'non_lus_proprietaire' => $conversation->non_lus_proprietaire + 1,
        ]);

        // Incrémenter nb_contacts sur l'annonce
        $annonce->increment('nb_contacts');

        $message->load('expediteur');

        return $this->created(
            new MessageResource($message),
            'Message envoyé avec succès'
        );

        // Notifier le destinataire
        $destinataire = $estProprietaire
            ? $conversation->locataire_id
            : $conversation->proprietaire_id;

        NotificationService::nouveauMessage(
            destinataireId: $destinataire,
            conversationId: $conversation->id,
            nomExpediteur:  auth()->user()->prenom . ' ' . auth()->user()->nom
        );

                // Après envoi du message — notifier le destinataire
        $destinataire = $estProprietaire
            ? $conversation->locataire
            : $conversation->proprietaire;

        if ($destinataire?->email) {
            EmailService::nouveauMessage(
                $message,
                auth()->user()->prenom . ' ' . auth()->user()->nom,
                $destinataire->email
            );
}
    }

    // ── DELETE /api/v1/messages/{id}
    // Supprimer un message
    public function destroy(int $id): JsonResponse
    {
        $message = Message::find($id);

        if (!$message) {
            return $this->notFound('Message introuvable');
        }

        // Seul l'expéditeur peut supprimer son message
        if ($message->expediteur_id !== auth()->id()) {
            return $this->forbidden('Vous ne pouvez pas supprimer ce message');
        }

        $message->delete();

        return $this->noContent('Message supprimé');
    }

    // ── PATCH /api/v1/messages/{id}/lu
    // Marquer un message comme lu
    public function marquerLu(int $id): JsonResponse
    {
        $message = Message::find($id);

        if (!$message) {
            return $this->notFound('Message introuvable');
        }

        $message->update([
            'lu'    => true,
            'lu_le' => now(),
        ]);

        return $this->success(null, 'Message marqué comme lu');
    }
}
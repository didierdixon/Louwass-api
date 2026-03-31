<?php
// app/Http/Controllers/Api/Legal/ContactController.php

namespace App\Http\Controllers\Api\Legal;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    use ApiResponse;

    // ── POST /api/v1/contact
    // Envoyer un message de contact
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nom'       => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email'],
            'telephone' => ['nullable', 'string'],
            'sujet'     => ['required', 'in:question_generale,probleme_technique,signalement,partenariat,presse,autre'],
            'message'   => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        $contact = Contact::create([
            'nom'       => $request->nom,
            'email'     => $request->email,
            'telephone' => $request->telephone,
            'sujet'     => $request->sujet,
            'message'   => $request->message,
            'user_id'   => auth()->id() ?? null,
            'statut'    => 'nouveau',
        ]);

        return $this->created([
            'id'     => $contact->id,
            'statut' => $contact->statut,
        ], 'Message envoyé avec succès. Nous vous répondrons dans les 24 heures.');
    }

    // ── GET /api/v1/admin/contacts
    // Lister tous les messages (admin)
    public function index(Request $request): JsonResponse
    {
        $contacts = Contact::with(['user', 'traitePar'])
            ->when(
                $request->filled('statut'),
                fn($q) => $q->where('statut', $request->statut)
            )
            ->when(
                $request->filled('sujet'),
                fn($q) => $q->where('sujet', $request->sujet)
            )
            ->when(
                $request->filled('q'),
                fn($q) => $q->where('nom', 'like', '%' . $request->q . '%')
                            ->orWhere('email', 'like', '%' . $request->q . '%')
            )
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return $this->paginated(
            $contacts->through(fn($c) => [
                'id'         => $c->id,
                'nom'        => $c->nom,
                'email'      => $c->email,
                'telephone'  => $c->telephone,
                'sujet'      => $c->sujet,
                'message'    => $c->message,
                'statut'     => $c->statut,
                'traite_par' => $c->traitePar
                    ? $c->traitePar->prenom . ' ' . $c->traitePar->nom
                    : null,
                'traite_le'  => $c->traite_le?->format('d/m/Y H:i'),
                'created_at' => $c->created_at?->format('d/m/Y H:i'),
            ]),
            'Messages de contact récupérés'
        );
    }

    // ── GET /api/v1/admin/contacts/stats
    // Statistiques des contacts
    public function stats(): JsonResponse
    {
        return $this->success([
            'total'    => Contact::count(),
            'nouveau'  => Contact::where('statut', 'nouveau')->count(),
            'en_cours' => Contact::where('statut', 'en_cours')->count(),
            'traite'   => Contact::where('statut', 'traite')->count(),

            // ── Par sujet
            'par_sujet' => [
                'question_generale'   => Contact::where('sujet', 'question_generale')->count(),
                'probleme_technique'  => Contact::where('sujet', 'probleme_technique')->count(),
                'signalement'         => Contact::where('sujet', 'signalement')->count(),
                'partenariat'         => Contact::where('sujet', 'partenariat')->count(),
                'presse'              => Contact::where('sujet', 'presse')->count(),
                'autre'               => Contact::where('sujet', 'autre')->count(),
            ],
        ], 'Statistiques contacts récupérées');
    }

    // ── PATCH /api/v1/admin/contacts/{id}/traiter
    // Traiter un message de contact
    public function traiter(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'statut'         => ['required', 'in:en_cours,traite'],
            'reponse_admin'  => ['nullable', 'string', 'max:2000'],
        ]);

        $contact = Contact::find($id);

        if (!$contact) {
            return $this->notFound('Message introuvable');
        }

        $contact->update([
            'statut'        => $request->statut,
            'reponse_admin' => $request->reponse_admin,
            'traite_par'    => auth()->id(),
            'traite_le'     => now(),
        ]);

        return $this->success([
            'id'            => $contact->id,
            'statut'        => $contact->statut,
            'reponse_admin' => $contact->reponse_admin,
            'traite_le'     => $contact->traite_le?->format('d/m/Y H:i'),
        ], 'Message traité avec succès');
    }

    // ── DELETE /api/v1/admin/contacts/{id}
    // Supprimer un message
    public function destroy(int $id): JsonResponse
    {
        $contact = Contact::find($id);

        if (!$contact) {
            return $this->notFound('Message introuvable');
        }

        $contact->delete();

        return $this->noContent('Message supprimé');
    }
}
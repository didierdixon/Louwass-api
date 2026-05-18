<?php
// app/Http/Controllers/Api/Visite/VisiteController.php

namespace App\Http\Controllers\Api\Visite;

use App\Http\Controllers\Controller;
use App\Http\Requests\Visite\StoreVisiteRequest;
use App\Http\Resources\VisiteResource;
use App\Models\Annonce;
use App\Models\Visite;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\NotificationService;
use App\Services\EmailService;
use Illuminate\Support\Facades\Mail;
use App\Mail\NouvelleVisiteMail;
use App\Mail\VisiteConfirmeeMail;

class VisiteController extends Controller
{
    use ApiResponse;

    // ── POST /api/v1/visites
    // Envoyer une demande de visite (locataire)
    public function store(StoreVisiteRequest $request): JsonResponse
    {
        $annonce = Annonce::find($request->annonce_id);

        // Vérifier que l'annonce est active
        if ($annonce->statut !== 'actif') {
            return $this->error('Cette annonce n\'est plus disponible', 400);
        }

        // Vérifier que le locataire ne demande pas
        // une visite sur sa propre annonce
        if ($annonce->user_id === auth()->id()) {
            return $this->error('Vous ne pouvez pas visiter votre propre annonce', 400);
        }

        // Vérifier si une visite en attente existe déjà
        $dejaEnAttente = Visite::where('annonce_id', $request->annonce_id)
                               ->where('locataire_id', auth()->id())
                               ->whereIn('statut', ['en_attente', 'confirmee'])
                               ->exists();

        if ($dejaEnAttente) {
            return $this->error(
                'Vous avez déjà une demande de visite en cours pour cette annonce',
                409
            );
        }

        $visite = Visite::create([
            'annonce_id'      => $request->annonce_id,
            'locataire_id'    => auth()->id(),
            'proprietaire_id' => $annonce->user_id,
            'date_souhaitee'  => $request->date_souhaitee,
            'heure_souhaitee' => $request->heure_souhaitee,
            'message'         => $request->message,
            'statut'          => 'en_attente',
        ]);

        $visite->load(['annonce.photos', 'locataire', 'proprietaire']);

try {
            $proprietaire = $visite->annonce->user;
            Mail::to($proprietaire->email)->send(new NouvelleVisiteMail($visite, $proprietaire));
        } catch (\Exception $e) {
            \Log::error('Email nouvelle visite: ' . $e->getMessage());
        }
// Notifications
NotificationService::nouvelleVisite(
    proprietaireId: $annonce->user_id,
    annonceId:      $annonce->id,
    titreBien:      $annonce->titre,
    nomLocataire:   auth()->user()->prenom . ' ' . auth()->user()->nom,
    dateVisite:     $request->date_souhaitee
);
EmailService::nouvelleVisite($visite);

return $this->created(
    new VisiteResource($visite),
    'Demande de visite envoyée avec succès'
);
}

    // ── GET /api/v1/visites
    // Visites envoyées par le locataire connecté
    public function index(Request $request): JsonResponse
    {
        $visites = Visite::with(['annonce.photos', 'proprietaire'])
            ->where('locataire_id', auth()->id())
            ->when($request->statut, fn($q) => $q->where('statut', $request->statut))
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->paginated(
            $visites->through(fn($v) => new VisiteResource($v)),
            'Demandes de visite récupérées'
        );
    }

    // ── GET /api/v1/visites/recues
    // Visites reçues par le propriétaire connecté
    public function recues(Request $request): JsonResponse
    {
        $visites = Visite::with(['annonce.photos', 'locataire'])
            ->where('proprietaire_id', auth()->id())
            ->when($request->statut, fn($q) => $q->where('statut', $request->statut))
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->paginated(
            $visites->through(fn($v) => new VisiteResource($v)),
            'Visites reçues récupérées'
        );
    }

    // ── PATCH /api/v1/visites/{id}/confirmer
    // Confirmer une visite (propriétaire)
    public function confirmer(int $id): JsonResponse
    {
        $visite = Visite::find($id);

        if (!$visite) {
            return $this->notFound('Demande de visite introuvable');
        }

        // Vérifier que c'est bien le propriétaire
        if ($visite->proprietaire_id !== auth()->id()) {
            return $this->forbidden('Action non autorisée');
        }

        // Vérifier que la visite est en attente
        if ($visite->statut !== 'en_attente') {
            return $this->error(
                'Seules les visites en attente peuvent être confirmées',
                400
            );
        }
          $visite->update([
    'statut'       => 'confirmee',
    'confirmee_le' => now(),
]);
try {
            $visite->load(['annonce', 'locataire']);
            Mail::to($visite->locataire->email)->send(new VisiteConfirmeeMail($visite, 'confirmee'));
        } catch (\Exception $e) {
            \Log::error('Email visite confirmée: ' . $e->getMessage());
        }

$visite->load(['annonce.photos', 'locataire', 'proprietaire']);

// Notifications
NotificationService::visiteConfirmee(
    locataireId: $visite->locataire_id,
    annonceId:   $visite->annonce_id,
    titreBien:   $visite->annonce->titre,
    dateVisite:  $visite->date_souhaitee
);
EmailService::visiteConfirmee($visite);

return $this->success(
    new VisiteResource($visite),
    'Visite confirmée avec succès'
);
}


    // ── PATCH /api/v1/visites/{id}/annuler
    // Annuler une visite (locataire ou propriétaire)
    public function annuler(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'motif' => ['nullable', 'string', 'max:300'],
        ]);

        $visite = Visite::find($id);

        if (!$visite) {
            return $this->notFound('Demande de visite introuvable');
        }

        // Vérifier que c'est le locataire ou le propriétaire
        $estConcerne = $visite->locataire_id === auth()->id()
                    || $visite->proprietaire_id === auth()->id();

        if (!$estConcerne) {
            return $this->forbidden('Action non autorisée');
        }

        // Vérifier que la visite n'est pas déjà terminée
        if (in_array($visite->statut, ['terminee', 'annulee'])) {
            return $this->error(
                'Cette visite ne peut plus être annulée',
                400
            );
        }

        $visite->update([
    'statut'       => 'confirmee',
    'confirmee_le' => now(),
]);

try {
            $visite->load(['annonce', 'locataire']);
            Mail::to($visite->locataire->email)->send(new VisiteConfirmeeMail($visite, 'annulee'));
        } catch (\Exception $e) {
            \Log::error('Email visite annulée: ' . $e->getMessage());
        }
$visite->load(['annonce.photos', 'locataire', 'proprietaire']);

// Notifications
NotificationService::visiteConfirmee(
    locataireId: $visite->locataire_id,
    annonceId:   $visite->annonce_id,
    titreBien:   $visite->annonce->titre,
    dateVisite:  $visite->date_souhaitee
);
EmailService::visiteConfirmee($visite);

return $this->success(
    new VisiteResource($visite),
    'Visite confirmée'
);
}

    // ── PATCH /api/v1/visites/{id}/terminer
    // Marquer la visite comme effectuée (propriétaire)
    public function terminer(int $id): JsonResponse
    {
        $visite = Visite::find($id);

        if (!$visite) {
            return $this->notFound('Demande de visite introuvable');
        }

        if ($visite->proprietaire_id !== auth()->id()) {
            return $this->forbidden('Action non autorisée');
        }

        if ($visite->statut !== 'confirmee') {
            return $this->error(
                'Seules les visites confirmées peuvent être marquées comme terminées',
                400
            );
        }

        $visite->update(['statut' => 'terminee']);

        return $this->success(
            new VisiteResource($visite),
            'Visite marquée comme terminée'
        );
    }
}

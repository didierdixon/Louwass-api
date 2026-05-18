<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Reservation;
use App\Models\Indisponibilite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use App\Mail\ReservationRecueMail;
use App\Mail\ReservationConfirmeeMail;

class ReservationController extends Controller
{
    // ── Vérifier la disponibilité d'une annonce
    public function disponibilites(string $annonceId): JsonResponse
    {
        $annonce = Annonce::where('id', $annonceId)
            ->where('transaction', 'courte_duree')
            ->first();

        if (!$annonce) {
            return response()->json([
                'success' => false,
                'message' => 'Annonce introuvable ou non éligible',
            ], 404);
        }

        // Récupérer les réservations confirmées/en attente
        $reservations = Reservation::where('annonce_id', $annonceId)
            ->whereIn('statut', ['confirmee', 'en_attente'])
            ->where('date_depart', '>=', now()->toDateString())
            ->get(['date_arrivee', 'date_depart', 'statut']);

        // Récupérer les indisponibilités
        $indisponibilites = Indisponibilite::where('annonce_id', $annonceId)
            ->where('date_fin', '>=', now()->toDateString())
            ->get(['date_debut', 'date_fin', 'motif']);

        // Construire la liste des dates indisponibles
        $datesIndisponibles = [];

        foreach ($reservations as $r) {
            $debut = Carbon::parse($r->date_arrivee);
            $fin = Carbon::parse($r->date_depart);
            while ($debut->lt($fin)) {
                $datesIndisponibles[] = $debut->toDateString();
                $debut->addDay();
            }
        }

        foreach ($indisponibilites as $i) {
            $debut = Carbon::parse($i->date_debut);
            $fin = Carbon::parse($i->date_fin);
            while ($debut->lte($fin)) {
                $datesIndisponibles[] = $debut->toDateString();
                $debut->addDay();
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'prix_par_nuit' => $annonce->prix_par_nuit,
                'nuits_minimum' => $annonce->nuits_minimum,
                'dates_indisponibles' => array_unique($datesIndisponibles),
                'reservations' => $reservations,
                'indisponibilites' => $indisponibilites,
            ],
        ]);
    }

    // ── Créer une réservation
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'annonce_id' => 'required|exists:annonces,id',
            'date_arrivee' => 'required|date|after_or_equal:today',
            'date_depart' => 'required|date|after:date_arrivee',
            'nb_voyageurs' => 'nullable|integer|min:1',
            'message' => 'nullable|string|max:500',
        ]);

        $annonce = Annonce::where('id', $request->annonce_id)
            ->where('transaction', 'courte_duree')
            ->where('statut', 'actif')
            ->first();

        if (!$annonce) {
            return response()->json([
                'success' => false,
                'message' => 'Annonce introuvable ou non disponible',
            ], 404);
        }

        // Empêcher de réserver sa propre annonce
        if ($annonce->user_id === auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Vous ne pouvez pas réserver votre propre annonce',
            ], 403);
        }

        $dateArrivee = Carbon::parse($request->date_arrivee);
        $dateDepart = Carbon::parse($request->date_depart);
        $nbNuits = $dateArrivee->diffInDays($dateDepart);

        // Vérifier le minimum de nuits
        if ($annonce->nuits_minimum && $nbNuits < $annonce->nuits_minimum) {
            return response()->json([
                'success' => false,
                'message' => "Le minimum est de {$annonce->nuits_minimum} nuits",
            ], 422);
        }

        // Vérifier les conflits de dates
        $conflit = Reservation::where('annonce_id', $annonce->id)
            ->whereIn('statut', ['confirmee', 'en_attente'])
            ->where(function ($q) use ($dateArrivee, $dateDepart) {
                $q->where(function ($q2) use ($dateArrivee, $dateDepart) {
                    $q2->where('date_arrivee', '<', $dateDepart)
                        ->where('date_depart', '>', $dateArrivee);
                });
            })
            ->exists();

        if ($conflit) {
            return response()->json([
                'success' => false,
                'message' => 'Ces dates ne sont pas disponibles',
            ], 422);
        }

        // Vérifier les indisponibilités
        $indispo = Indisponibilite::where('annonce_id', $annonce->id)
            ->where(function ($q) use ($dateArrivee, $dateDepart) {
                $q->where('date_debut', '<', $dateDepart)
                    ->where('date_fin', '>=', $dateArrivee);
            })
            ->exists();

        if ($indispo) {
            return response()->json([
                'success' => false,
                'message' => 'Ces dates sont bloquées par le propriétaire',
            ], 422);
        }

        $prixTotal = $nbNuits * $annonce->prix_par_nuit;

        $reservation = Reservation::create([
            'annonce_id' => $annonce->id,
            'user_id' => auth()->id(),
            'date_arrivee' => $dateArrivee,
            'date_depart' => $dateDepart,
            'nb_nuits' => $nbNuits,
            'prix_par_nuit' => $annonce->prix_par_nuit,
            'prix_total' => $prixTotal,
            'nb_voyageurs' => $request->nb_voyageurs ?? 1,
            'message' => $request->message,
            'statut' => 'en_attente',
        ]);

        $reservation->load(['annonce', 'user']);
// Envoyer email au propriétaire
        try {
            $proprietaire = $reservation->annonce->user;
            Mail::to($proprietaire->email)->send(new ReservationRecueMail($reservation, $proprietaire));
        } catch (\Exception $e) {
            \Log::error('Email reservation reçue: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Demande de réservation envoyée',
            'data' => $reservation,
        ], 201);
    }

    // ── Mes réservations (locataire)
    public function mesReservations(): JsonResponse
    {
        $reservations = Reservation::where('user_id', auth()->id())
            ->with(['annonce:id,titre,ville,prix_par_nuit', 'annonce.photos'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $reservations,
        ]);
    }

    // ── Réservations reçues (propriétaire)
    public function reservationsRecues(): JsonResponse
    {
        $reservations = Reservation::whereHas('annonce', function ($q) {
            $q->where('user_id', auth()->id());
        })
            ->with(['annonce:id,titre,ville', 'user:id,nom,prenom,telephone,email'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $reservations,
        ]);
    }

    // ── Confirmer une réservation (propriétaire)
    public function confirmer(string $id): JsonResponse
    {
        $reservation = Reservation::whereHas('annonce', function ($q) {
            $q->where('user_id', auth()->id());
        })->findOrFail($id);

        if ($reservation->statut !== 'en_attente') {
            return response()->json([
                'success' => false,
                'message' => 'Cette réservation ne peut plus être confirmée',
            ], 422);
        }

        $reservation->update([
            'statut' => 'confirmee',
            'confirmee_le' => now(),
        ]);
// Envoyer email au locataire
        try {
            $reservation->load(['annonce', 'user']);
            Mail::to($reservation->user->email)->send(new ReservationConfirmeeMail($reservation, 'confirmee'));
        } catch (\Exception $e) {
            \Log::error('Email reservation confirmée: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Réservation confirmée',
            'data' => $reservation,
        ]);
    }

    // ── Refuser une réservation (propriétaire)
    public function refuser(Request $request, string $id): JsonResponse
    {
        $reservation = Reservation::whereHas('annonce', function ($q) {
            $q->where('user_id', auth()->id());
        })->findOrFail($id);

        if ($reservation->statut !== 'en_attente') {
            return response()->json([
                'success' => false,
                'message' => 'Cette réservation ne peut plus être refusée',
            ], 422);
        }

        $reservation->update([
            'statut' => 'refusee',
            'motif_annulation' => $request->motif ?? 'Refusée par le propriétaire',
            'annulee_le' => now(),
        ]);
try {
            $reservation->load(['annonce', 'user']);
            Mail::to($reservation->user->email)->send(new ReservationConfirmeeMail($reservation, 'refusee'));
        } catch (\Exception $e) {
            \Log::error('Email reservation refusée: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Réservation refusée',
            'data' => $reservation,
        ]);
    }

    // ── Annuler une réservation (locataire)
    public function annuler(Request $request, string $id): JsonResponse
    {
        $reservation = Reservation::where('user_id', auth()->id())
            ->findOrFail($id);

        if (!in_array($reservation->statut, ['en_attente', 'confirmee'])) {
            return response()->json([
                'success' => false,
                'message' => 'Cette réservation ne peut plus être annulée',
            ], 422);
        }

        $reservation->update([
            'statut' => 'annulee',
            'motif_annulation' => $request->motif ?? 'Annulée par le locataire',
            'annulee_le' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Réservation annulée',
            'data' => $reservation,
        ]);
    }

    // ── Ajouter une indisponibilité (propriétaire)
    public function ajouterIndisponibilite(Request $request): JsonResponse
    {
        $request->validate([
            'annonce_id' => 'required|exists:annonces,id',
            'date_debut' => 'required|date|after_or_equal:today',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'motif' => 'nullable|string|max:255',
        ]);

        $annonce = Annonce::where('id', $request->annonce_id)
            ->where('user_id', auth()->id())
            ->where('transaction', 'courte_duree')
            ->first();

        if (!$annonce) {
            return response()->json([
                'success' => false,
                'message' => 'Annonce introuvable',
            ], 404);
        }

        $indispo = Indisponibilite::create([
            'annonce_id' => $annonce->id,
            'date_debut' => $request->date_debut,
            'date_fin' => $request->date_fin,
            'motif' => $request->motif,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Indisponibilité ajoutée',
            'data' => $indispo,
        ], 201);
    }

    // ── Supprimer une indisponibilité (propriétaire)
    public function supprimerIndisponibilite(string $id): JsonResponse
    {
        $indispo = Indisponibilite::whereHas('annonce', function ($q) {
            $q->where('user_id', auth()->id());
        })->findOrFail($id);

        $indispo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Indisponibilité supprimée',
        ]);
    }
}

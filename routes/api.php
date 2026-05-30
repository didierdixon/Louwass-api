<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Annonce\AnnonceController;
use App\Http\Controllers\Api\Annonce\PhotoAnnonceController;
use App\Http\Controllers\Api\Favori\FavoriController;
use App\Http\Controllers\Api\Visite\VisiteController;
use App\Http\Controllers\Api\Dashboard\DashboardLocataireController;
use App\Http\Controllers\Api\Dashboard\DashboardProprietaireController;
use App\Http\Controllers\Api\Messagerie\ConversationController;
use App\Http\Controllers\Api\Messagerie\MessageController;
use App\Http\Controllers\Api\Recherche\RechercheController;
use App\Http\Controllers\Api\Admin\AdminAnnonceController;
use App\Http\Controllers\Api\Admin\AdminUserController;
use App\Http\Controllers\Api\Admin\AdminStatsController;
use App\Http\Controllers\Api\Agence\AgenceController;
use App\Http\Controllers\Api\Signalement\SignalementController;
use App\Http\Controllers\Api\Notification\NotificationController;
use App\Http\Controllers\Api\Blog\BlogController;
use App\Http\Controllers\Api\Quartier\QuartierController;
use App\Http\Controllers\Api\Avis\AvisController;
use App\Http\Controllers\Api\Geo\GeoController;
use App\Http\Controllers\Api\Legal\PageLegaleController;
use App\Http\Controllers\Api\Legal\ContactController;
use App\Http\Controllers\Api\Auth\PasswordController;
use App\Http\Controllers\Api\Auth\OtpController;
use App\Http\Controllers\Api\Auth\CompteController;
use App\Http\Controllers\Api\Kyc\KycController;
use App\Http\Controllers\Api\Admin\AdminExportController;
use App\Http\Controllers\Api\Sponsoring\SponsoringController;

Route::prefix('v1')->group(function () {

    // ════════════════════════════════
    // ROUTES PUBLIQUES
    // ════════════════════════════════
// ── Auth Google
Route::get('/auth/google/redirect', [App\Http\Controllers\Api\GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [App\Http\Controllers\Api\GoogleAuthController::class, 'callback']);
Route::post('/auth/google/mobile', [App\Http\Controllers\Api\GoogleAuthController::class, 'mobileCallback']);
Route::get('/profil-public/{id}', [App\Http\Controllers\Api\ProfilPublicController::class, 'show']);

Route::post('/auth/password/forgot', [App\Http\Controllers\Api\Auth\PasswordController::class, 'forgot']);
Route::post('/auth/password/reset', [App\Http\Controllers\Api\Auth\PasswordController::class, 'reset']);

// ── Plans (public)
Route::get('/plans', [App\Http\Controllers\Api\AbonnementController::class, 'plans']);
    // ── Auth
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
        Route::post('login',    [AuthController::class, 'login'])->middleware('throttle:login');

    });

// Pubs
Route::get('/pubs', [App\Http\Controllers\Api\Pub\EspacePubController::class, 'index']);
Route::post('/pubs/{id}/clic', [App\Http\Controllers\Api\Pub\EspacePubController::class, 'clic']);

// ── Paiements (IPN PayTech - public)
Route::post('/paiements/ipn', [App\Http\Controllers\Api\PaiementController::class, 'ipn']);
Route::get('/paiements/statut', [App\Http\Controllers\Api\PaiementController::class, 'verifierStatut']);

    // ── Contact
    Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:contact');
    Route::get('utilisateurs/{id}/badges', [KycController::class, 'badges']);
    Route::get('sponsoring/formules', [SponsoringController::class, 'formules']);
    Route::get('/annonces/{id}/disponibilites', [App\Http\Controllers\Api\ReservationController::class, 'disponibilites']);

    // ── Publiques avec throttle
    Route::middleware('throttle:api')->group(function () {
        Route::get('annonces',                       [AnnonceController::class, 'index']);
        Route::get('annonces/{id}',                  [AnnonceController::class, 'show']);
        Route::get('annonces/{id}/photos',           [PhotoAnnonceController::class, 'index']);
        Route::get('annonces/{annonce}/similaires',  [AnnonceController::class, 'similaires']);
        Route::get('recherche',                      [RechercheController::class, 'index']);
        Route::get('recherche/suggestions',          [RechercheController::class, 'suggestions']);
        Route::get('recherche/carte',                [RechercheController::class, 'carte']);
        Route::get('quartiers',                      [QuartierController::class, 'index']);
        Route::get('quartiers/populaires',           [QuartierController::class, 'populaires']);
        Route::get('quartiers/{slug}',               [QuartierController::class, 'show']);
        Route::get('agences',                        [AgenceController::class, 'index']);
        Route::get('agences/{id}',                   [AgenceController::class, 'show']);
        Route::get('agences/{id}/annonces',          [AgenceController::class, 'annonces']);
        Route::get('agences/{id}/avis',              [AgenceController::class, 'avis']);
        Route::get('avis/{user_id}',                 [AvisController::class, 'index']);
        Route::get('blog/articles',                  [BlogController::class, 'index']);
        Route::get('blog/articles/{slug}',           [BlogController::class, 'show']);
        Route::get('blog/categories',                [BlogController::class, 'categories']);
        Route::get('blog/categories/{slug}/articles',[BlogController::class, 'articlesByCategorie']);
        Route::get('legal',                          [PageLegaleController::class, 'index']);
        Route::get('legal/{type}',                   [PageLegaleController::class, 'show']);
        Route::get('geo/annonces',                   [GeoController::class, 'annonces']);
        Route::get('geo/quartiers',                  [GeoController::class, 'quartiers']);
        Route::get('geo/carte',                      [GeoController::class, 'carte']);
        Route::get('recherche/global',               [RechercheController::class, 'global']);
    });

    // ════════════════════════════════
    // ROUTES PROTÉGÉES
    // ════════════════════════════════

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

        // ── Auth
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me',      [AuthController::class, 'me']);

// ── Paiements
    Route::post('/paiements/abonnement', [App\Http\Controllers\Api\PaiementController::class, 'initierPaiementAbonnement']);
    Route::post('/paiements/sponsoring', [App\Http\Controllers\Api\PaiementController::class, 'initierPaiementSponsoring']);

        // ── Annonces
        Route::post('annonces',                   [AnnonceController::class, 'store'])->middleware('throttle:upload');
        Route::put('annonces/{annonce}',          [AnnonceController::class, 'update']);
        Route::delete('annonces/{annonce}',       [AnnonceController::class, 'destroy']);
        Route::patch('annonces/{annonce}/statut', [AnnonceController::class, 'updateStatut']);

        // ── Photos annonces
        Route::post('annonces/{id}/photos',                    [PhotoAnnonceController::class, 'store'])->middleware('throttle:upload');
        Route::delete('annonces/{id}/photos/{photo_id}',       [PhotoAnnonceController::class, 'destroy']);
        Route::patch('annonces/{id}/photos/{photo_id}/principale', [PhotoAnnonceController::class, 'setPrincipale']);
        Route::patch('annonces/{id}/photos/reordonner',        [PhotoAnnonceController::class, 'reordonner']);

        // ── Favoris
        Route::get('favoris',                    [FavoriController::class, 'index']);
        Route::post('favoris/{annonce_id}',      [FavoriController::class, 'store']);
        Route::delete('favoris/{annonce_id}',    [FavoriController::class, 'destroy']);
        Route::get('favoris/check/{annonce_id}', [FavoriController::class, 'check']);

// ── Alertes
    Route::get('/alertes', [App\Http\Controllers\Api\AlerteController::class, 'index']);
    Route::post('/alertes', [App\Http\Controllers\Api\AlerteController::class, 'store']);
    Route::put('/alertes/{id}', [App\Http\Controllers\Api\AlerteController::class, 'update']);
    Route::delete('/alertes/{id}', [App\Http\Controllers\Api\AlerteController::class, 'destroy']);
    Route::patch('/alertes/{id}/toggle', [App\Http\Controllers\Api\AlerteController::class, 'toggle']);

        // ── Visites
        Route::post('visites',                 [VisiteController::class, 'store']);
        Route::get('visites',                  [VisiteController::class, 'index']);
        Route::get('visites/recues',           [VisiteController::class, 'recues']);
        Route::patch('visites/{id}/confirmer', [VisiteController::class, 'confirmer']);
        Route::patch('visites/{id}/annuler',   [VisiteController::class, 'annuler']);
        Route::patch('visites/{id}/terminer',  [VisiteController::class, 'terminer']);
// ntifications push firebase
Route::post('/auth/fcm-token', [App\Http\Controllers\Api\Auth\CompteController::class, 'storeFcmToken']);

// ── Abonnements
    Route::get('/abonnement', [App\Http\Controllers\Api\AbonnementController::class, 'monAbonnement']);
    Route::post('/abonnement/souscrire', [App\Http\Controllers\Api\AbonnementController::class, 'souscrire']);
    Route::patch('/abonnement/annuler', [App\Http\Controllers\Api\AbonnementController::class, 'annuler']);
    Route::post('/abonnement/offrir-essai', [App\Http\Controllers\Api\AbonnementController::class, 'offrirEssai']);

// ── Réservations
    Route::post('/reservations', [App\Http\Controllers\Api\ReservationController::class, 'store']);
    Route::get('/reservations', [App\Http\Controllers\Api\ReservationController::class, 'mesReservations']);
    Route::get('/reservations/recues', [App\Http\Controllers\Api\ReservationController::class, 'reservationsRecues']);
    Route::patch('/reservations/{id}/confirmer', [App\Http\Controllers\Api\ReservationController::class, 'confirmer']);
    Route::patch('/reservations/{id}/refuser', [App\Http\Controllers\Api\ReservationController::class, 'refuser']);
    Route::patch('/reservations/{id}/annuler', [App\Http\Controllers\Api\ReservationController::class, 'annuler']);
    Route::post('/indisponibilites', [App\Http\Controllers\Api\ReservationController::class, 'ajouterIndisponibilite']);
    Route::delete('/indisponibilites/{id}', [App\Http\Controllers\Api\ReservationController::class, 'supprimerIndisponibilite']);



        // ── Dashboard Locataire
        Route::prefix('dashboard/locataire')->group(function () {
            Route::get('stats',   [DashboardLocataireController::class, 'stats']);
            Route::get('favoris', [DashboardLocataireController::class, 'favoris']);
            Route::get('visites', [DashboardLocataireController::class, 'visites']);
            Route::put('profil',  [DashboardLocataireController::class, 'updateProfil']);
        });

        // ── Dashboard Propriétaire
        Route::prefix('dashboard/proprio')->group(function () {
            Route::get('stats',               [DashboardProprietaireController::class, 'stats']);
            Route::get('annonces',            [DashboardProprietaireController::class, 'annonces']);
            Route::get('annonces/{id}/stats', [DashboardProprietaireController::class, 'statsAnnonce']);
            Route::get('visites',             [DashboardProprietaireController::class, 'visites']);
            Route::put('profil',              [DashboardProprietaireController::class, 'updateProfil']);
            Route::get('paiements',           [DashboardProprietaireController::class, 'paiements']);
        });

        // ── Messagerie
        Route::prefix('messages')->group(function () {
            Route::get('conversations',     [ConversationController::class, 'index']);
            Route::get('non-lus',           [ConversationController::class, 'nonLus']);
            Route::get('{conversation_id}', [ConversationController::class, 'show']);
            Route::post('/',                [MessageController::class, 'store']);
            Route::delete('{id}',           [MessageController::class, 'destroy']);
            Route::patch('{id}/lu',         [MessageController::class, 'marquerLu']);
        });

        // ── Recherche alertes
        Route::post('recherche/alertes',        [RechercheController::class, 'storeAlerte']);
        Route::get('recherche/alertes',         [RechercheController::class, 'indexAlertes']);
        Route::delete('recherche/alertes/{id}', [RechercheController::class, 'destroyAlerte']);

        // ── Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/',                 [NotificationController::class, 'index']);
            Route::get('compteur',          [NotificationController::class, 'compteur']);
            Route::patch('{id}/lu',         [NotificationController::class, 'marquerLu']);
            Route::patch('tout-lire',       [NotificationController::class, 'toutLire']);
            Route::delete('{id}',           [NotificationController::class, 'destroy']);
            Route::delete('tout-supprimer', [NotificationController::class, 'toutSupprimer']);
            Route::post('preferences',      [NotificationController::class, 'preferences']);
        });

        // ── Agences
        Route::prefix('agences')->group(function () {
            Route::put('{id}',             [AgenceController::class, 'update']);
            Route::post('{id}/logo',       [AgenceController::class, 'uploadLogo'])->middleware('throttle:upload');
            Route::post('{id}/avis',       [AgenceController::class, 'storeAvis']);
            Route::post('{id}/abonnement', [AgenceController::class, 'abonnement']);
        });

        // ── Signalements
        Route::post('signalements', [SignalementController::class, 'store'])->middleware('throttle:signalement');

        // ── Avis
        Route::post('avis', [AvisController::class, 'store']);

        // ── Géolocalisation
        Route::post('geo/geocode', [GeoController::class, 'geocode']);
        Route::post('geo/reverse', [GeoController::class, 'reverse']);

        // ── Changement de mot de passe
        Route::put('auth/password', [PasswordController::class, 'change']);

                // ── OTP — doit être ICI à l'intérieur
        Route::post('auth/otp/envoyer',  [OtpController::class, 'envoyer']);
        Route::post('auth/otp/verifier', [OtpController::class, 'verifier']);
        Route::post('auth/otp/renvoyer', [OtpController::class, 'renvoyer']);
        Route::put('auth/telephone',     [OtpController::class, 'updateTelephone']);

        // ── Compte RGPD
        Route::delete('auth/compte',        [CompteController::class, 'supprimer']);
        Route::get('auth/compte/export',    [CompteController::class, 'exporter']);

        // ── Dashboard Propriétaire
        Route::prefix('dashboard/proprio')->group(function () {
        Route::get('stats',                  [DashboardProprietaireController::class, 'stats']);
        Route::get('stats/evolution',        [DashboardProprietaireController::class, 'evolution']); // ← nouveau
        Route::get('annonces',               [DashboardProprietaireController::class, 'annonces']);
        Route::get('annonces/{id}/stats',    [DashboardProprietaireController::class, 'statsAnnonce']);
        Route::get('visites',                [DashboardProprietaireController::class, 'visites']);
        Route::put('profil',                 [DashboardProprietaireController::class, 'updateProfil']);
        Route::get('paiements',              [DashboardProprietaireController::class, 'paiements']);
});

        Route::post('kyc/soumettre',  [KycController::class, 'soumettre'])
            ->middleware('throttle:upload');
        Route::get('kyc/statut',      [KycController::class, 'statut']);

            Route::post('sponsoring/initier',               [SponsoringController::class, 'initier']);
            Route::post('sponsoring/{id}/confirmer',         [SponsoringController::class, 'confirmerPaiement']);
            Route::get('sponsoring/mes-sponsorisations',     [SponsoringController::class, 'mesSponsorisations']);


    }); // ── fin auth:sanctum

    // ════════════════════════════════
    // ROUTES ADMIN
    // ════════════════════════════════

    Route::middleware(['auth:sanctum', 'admin', 'throttle:api'])
         ->prefix('admin')
         ->group(function () {

        // Stats
        Route::get('stats',           [AdminStatsController::class, 'index']);
        Route::get('stats/evolution', [AdminStatsController::class, 'evolution']);

        // Annonces
        Route::get('annonces',                    [AdminAnnonceController::class, 'index']);
        Route::get('annonces/attente',            [AdminAnnonceController::class, 'enAttente']);
        Route::patch('annonces/{id}/valider',     [AdminAnnonceController::class, 'valider']);
        Route::patch('annonces/{id}/rejeter',     [AdminAnnonceController::class, 'rejeter']);
        Route::patch('annonces/{id}/suspendre',   [AdminAnnonceController::class, 'suspendre']);
        Route::delete('annonces/{id}',            [AdminAnnonceController::class, 'destroy']);

        // Users
        Route::get('users',                [AdminUserController::class, 'index']);
        Route::get('users/{id}',           [AdminUserController::class, 'show']);
        Route::patch('users/{id}/ban',     [AdminUserController::class, 'ban']);
        Route::patch('users/{id}/unban',   [AdminUserController::class, 'unban']);
        Route::patch('users/{id}/role',    [AdminUserController::class, 'changerRole']);
        Route::delete('users/{id}',        [AdminUserController::class, 'destroy']);
        Route::get('admins', [App\Http\Controllers\Api\Admin\AdminUserController::class, 'admins']);
Route::post('admins', [App\Http\Controllers\Api\Admin\AdminUserController::class, 'createAdmin']);
Route::put('admins/{id}/permissions', [App\Http\Controllers\Api\Admin\AdminUserController::class, 'updatePermissions']);
Route::delete('admins/{id}', [App\Http\Controllers\Api\Admin\AdminUserController::class, 'revokeAdmin']);
// Admin Pubs
Route::get('/admin/pubs', [App\Http\Controllers\Api\Pub\EspacePubController::class, 'adminIndex']);
Route::post('/admin/pubs', [App\Http\Controllers\Api\Pub\EspacePubController::class, 'store']);
Route::put('/admin/pubs/{id}', [App\Http\Controllers\Api\Pub\EspacePubController::class, 'update']);
Route::delete('/admin/pubs/{id}', [App\Http\Controllers\Api\Pub\EspacePubController::class, 'destroy']);
Route::get('/admin/pubs/stats', [App\Http\Controllers\Api\Pub\EspacePubController::class, 'stats']);
        // Agences
        Route::post('agences', [AgenceController::class, 'store']);

        // Signalements
        Route::get('signalements',                    [SignalementController::class, 'index']);
        Route::get('signalements/stats',              [SignalementController::class, 'stats']);
        Route::patch('signalements/{id}/traiter',     [SignalementController::class, 'traiter']);
        Route::delete('signalements/{id}',            [SignalementController::class, 'destroy']);

        // Avis
        Route::get('avis',                    [AvisController::class, 'adminIndex']);
        Route::patch('avis/{id}/approuver',   [AvisController::class, 'approuver']);
        Route::patch('avis/{id}/rejeter',     [AvisController::class, 'rejeter']);
        Route::delete('avis/{id}',            [AvisController::class, 'destroy']);

        // Blog
        Route::post('blog/categories',      [BlogController::class, 'storeCategorie']);
        Route::post('blog/articles',        [BlogController::class, 'store']);
        Route::put('blog/articles/{id}',    [BlogController::class, 'update']);
        Route::delete('blog/articles/{id}', [BlogController::class, 'destroy']);

        // Quartiers
        Route::post('quartiers',                    [QuartierController::class, 'store']);
        Route::put('quartiers/{id}',                [QuartierController::class, 'update']);
        Route::get('quartiers/stats',               [QuartierController::class, 'stats']);
        Route::patch('quartiers/{id}/recalculer',   [QuartierController::class, 'recalculerPrix']);

        // Légal
        Route::post('legal',     [PageLegaleController::class, 'store']);
        Route::put('legal/{id}', [PageLegaleController::class, 'update']);

        // Contacts
        Route::get('contacts',                  [ContactController::class, 'index']);
        Route::get('contacts/stats',            [ContactController::class, 'stats']);
        Route::patch('contacts/{id}/traiter',   [ContactController::class, 'traiter']);
        Route::delete('contacts/{id}',          [ContactController::class, 'destroy']);

        // ── KYC admin
        Route::get('kyc',                     [KycController::class, 'index']);
        Route::get('kyc/stats',               [KycController::class, 'stats']);
        Route::get('kyc/{id}',                [KycController::class, 'show']);
        Route::patch('kyc/{id}/approuver',    [KycController::class, 'approuver']);
        Route::patch('kyc/{id}/rejeter',      [KycController::class, 'rejeter']);


            // ── Export CSV
        Route::prefix('export')->group(function () {
        Route::get('users',    [AdminExportController::class, 'users']);
        Route::get('annonces', [AdminExportController::class, 'annonces']);
        Route::get('visites',  [AdminExportController::class, 'visites']);
        Route::get('kyc',      [AdminExportController::class, 'kyc']);
        Route::get('contacts', [AdminExportController::class, 'contacts']);
        Route::get('stats',    [AdminExportController::class, 'stats']);
    });


        Route::get('sponsoring',                [SponsoringController::class, 'adminIndex']);
        Route::get('sponsoring/stats',          [SponsoringController::class, 'adminStats']);
        Route::patch('sponsoring/{id}/offrir',  [SponsoringController::class, 'offrir']);
        Route::patch('sponsoring/{id}/annuler', [SponsoringController::class, 'annuler']);

    }); // ── fin admin

}); // ── fin v1

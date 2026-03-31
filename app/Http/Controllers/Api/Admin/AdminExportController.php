<?php
// app/Http/Controllers/Api/Admin/AdminExportController.php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Contact;
use App\Models\KycVerification;
use App\Models\User;
use App\Models\Visite;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AdminExportController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/admin/export/users
    // Exporter les utilisateurs en CSV
    public function users(Request $request)
    {
        $request->validate([
            'role'   => ['nullable', 'in:locataire,proprietaire,agence,admin'],
            'actif'  => ['nullable', 'boolean'],
            'depuis' => ['nullable', 'date'],
        ]);

        $users = User::query()
            ->when($request->filled('role'),  fn($q) => $q->where('role', $request->role))
            ->when($request->filled('actif'), fn($q) => $q->where('actif', $request->boolean('actif')))
            ->when($request->filled('depuis'),fn($q) => $q->whereDate('created_at', '>=', $request->depuis))
            ->orderBy('created_at', 'desc')
            ->get();

        $csv = $this->genererCsv(
            // ── En-têtes
            ['ID', 'Nom', 'Prénom', 'Email', 'Téléphone', 'Rôle', 'KYC Vérifié',
             'Tél. Vérifié', 'Score Fiabilité', 'Actif', 'Inscrit le'],
            // ── Données
            $users->map(fn($u) => [
                $u->id,
                $u->nom,
                $u->prenom,
                $u->email,
                $u->telephone,
                $u->role,
                $u->kyc_verifie ? 'Oui' : 'Non',
                $u->telephone_verifie ? 'Oui' : 'Non',
                $u->score_fiabilite,
                $u->actif ? 'Actif' : 'Suspendu',
                $u->created_at?->format('d/m/Y H:i'),
            ])->toArray()
        );

        return $this->telecharger($csv, 'louwass_utilisateurs_' . now()->format('Ymd') . '.csv');
    }

    // ── GET /api/v1/admin/export/annonces
    // Exporter les annonces en CSV
    public function annonces(Request $request)
    {
        $request->validate([
            'statut'      => ['nullable', 'in:actif,en_attente,loue,vendu,suspendu'],
            'transaction' => ['nullable', 'in:location,vente'],
            'type'        => ['nullable', 'string'],
            'depuis'      => ['nullable', 'date'],
        ]);

        $annonces = Annonce::with(['user', 'quartier'])
            ->when($request->filled('statut'),      fn($q) => $q->where('statut', $request->statut))
            ->when($request->filled('transaction'),  fn($q) => $q->where('transaction', $request->transaction))
            ->when($request->filled('type'),         fn($q) => $q->where('type', $request->type))
            ->when($request->filled('depuis'),       fn($q) => $q->whereDate('created_at', '>=', $request->depuis))
            ->orderBy('created_at', 'desc')
            ->get();

        $csv = $this->genererCsv(
            ['ID', 'Titre', 'Type', 'Transaction', 'Prix (FCFA)', 'Ville', 'Quartier',
             'Chambres', 'Surface (m²)', 'Statut', 'Sponsorisé', 'Vues', 'Contacts',
             'Favoris', 'Propriétaire', 'Email Proprio', 'Créé le'],
            $annonces->map(fn($a) => [
                $a->id,
                $a->titre,
                $a->type,
                $a->transaction,
                $a->prix,
                $a->ville,
                $a->quartier?->nom ?? '',
                $a->chambres ?? '',
                $a->surface ?? '',
                $a->statut,
                $a->sponsorise ? 'Oui' : 'Non',
                $a->nb_vues,
                $a->nb_contacts,
                $a->nb_favoris,
                $a->user ? $a->user->prenom . ' ' . $a->user->nom : '',
                $a->user?->email ?? '',
                $a->created_at?->format('d/m/Y H:i'),
            ])->toArray()
        );

        return $this->telecharger($csv, 'louwass_annonces_' . now()->format('Ymd') . '.csv');
    }

    // ── GET /api/v1/admin/export/visites
    // Exporter les visites en CSV
    public function visites(Request $request)
    {
        $request->validate([
            'statut' => ['nullable', 'in:en_attente,confirmee,annulee,terminee'],
            'depuis' => ['nullable', 'date'],
        ]);

        $visites = Visite::with(['annonce', 'locataire', 'proprietaire'])
            ->when($request->filled('statut'), fn($q) => $q->where('statut', $request->statut))
            ->when($request->filled('depuis'), fn($q) => $q->whereDate('created_at', '>=', $request->depuis))
            ->orderBy('created_at', 'desc')
            ->get();

        $csv = $this->genererCsv(
            ['ID', 'Annonce', 'Locataire', 'Email Locataire', 'Tél. Locataire',
             'Propriétaire', 'Date souhaitée', 'Heure', 'Statut', 'Demandé le'],
            $visites->map(fn($v) => [
                $v->id,
                $v->annonce?->titre ?? '',
                $v->locataire ? $v->locataire->prenom . ' ' . $v->locataire->nom : '',
                $v->locataire?->email ?? '',
                $v->locataire?->telephone ?? '',
                $v->proprietaire ? $v->proprietaire->prenom . ' ' . $v->proprietaire->nom : '',
                $v->date_souhaitee?->format('d/m/Y') ?? '',
                $v->heure_souhaitee,
                $v->statut,
                $v->created_at?->format('d/m/Y H:i'),
            ])->toArray()
        );

        return $this->telecharger($csv, 'louwass_visites_' . now()->format('Ymd') . '.csv');
    }

    // ── GET /api/v1/admin/export/kyc
    // Exporter les demandes KYC en CSV
    public function kyc(Request $request)
    {
        $request->validate([
            'statut' => ['nullable', 'in:en_attente,en_cours,approuve,rejete'],
            'depuis' => ['nullable', 'date'],
        ]);

        $kycs = KycVerification::with(['user', 'traitePar'])
            ->when($request->filled('statut'), fn($q) => $q->where('statut', $request->statut))
            ->when($request->filled('depuis'), fn($q) => $q->whereDate('created_at', '>=', $request->depuis))
            ->orderBy('created_at', 'desc')
            ->get();

        $csv = $this->genererCsv(
            ['ID', 'Utilisateur', 'Email', 'Rôle', 'Type Document', 'Nom Document',
             'Prénom Document', 'Numéro Document', 'Date Expiration', 'Statut',
             'Motif Rejet', 'Traité par', 'Traité le', 'Soumis le'],
            $kycs->map(fn($k) => [
                $k->id,
                $k->user ? $k->user->prenom . ' ' . $k->user->nom : '',
                $k->user?->email ?? '',
                $k->user?->role ?? '',
                $k->type_document,
                $k->nom_document,
                $k->prenom_document,
                $k->numero_document,
                $k->date_expiration?->format('d/m/Y') ?? '',
                $k->statut,
                $k->motif_rejet ?? '',
                $k->traitePar ? $k->traitePar->prenom . ' ' . $k->traitePar->nom : '',
                $k->traite_le?->format('d/m/Y H:i') ?? '',
                $k->created_at?->format('d/m/Y H:i'),
            ])->toArray()
        );

        return $this->telecharger($csv, 'louwass_kyc_' . now()->format('Ymd') . '.csv');
    }

    // ── GET /api/v1/admin/export/contacts
    // Exporter les messages de contact en CSV
    public function contacts(Request $request)
    {
        $request->validate([
            'statut' => ['nullable', 'in:nouveau,en_cours,traite'],
            'depuis' => ['nullable', 'date'],
        ]);

        $contacts = Contact::query()
            ->when($request->filled('statut'), fn($q) => $q->where('statut', $request->statut))
            ->when($request->filled('depuis'), fn($q) => $q->whereDate('created_at', '>=', $request->depuis))
            ->orderBy('created_at', 'desc')
            ->get();

        $csv = $this->genererCsv(
            ['ID', 'Nom', 'Email', 'Téléphone', 'Sujet', 'Message', 'Statut',
             'Réponse Admin', 'Reçu le'],
            $contacts->map(fn($c) => [
                $c->id,
                $c->nom,
                $c->email,
                $c->telephone ?? '',
                $c->sujet,
                $c->message,
                $c->statut,
                $c->reponse_admin ?? '',
                $c->created_at?->format('d/m/Y H:i'),
            ])->toArray()
        );

        return $this->telecharger($csv, 'louwass_contacts_' . now()->format('Ymd') . '.csv');
    }

    // ── GET /api/v1/admin/export/stats
    // Exporter les statistiques globales en CSV
    public function stats()
    {
        $lignes = [
            ['=== STATISTIQUES LOUWASS — ' . now()->format('d/m/Y') . ' ==='],
            [],
            ['--- UTILISATEURS ---'],
            ['Total',         User::count()],
            ['Locataires',    User::where('role', 'locataire')->count()],
            ['Propriétaires', User::where('role', 'proprietaire')->count()],
            ['Agences',       User::where('role', 'agence')->count()],
            ['KYC vérifiés',  User::where('kyc_verifie', true)->count()],
            ['Suspendus',     User::where('actif', false)->count()],
            [],
            ['--- ANNONCES ---'],
            ['Total',         Annonce::count()],
            ['Actives',       Annonce::where('statut', 'actif')->count()],
            ['En attente',    Annonce::where('statut', 'en_attente')->count()],
            ['Louées',        Annonce::where('statut', 'loue')->count()],
            ['Vendues',       Annonce::where('statut', 'vendu')->count()],
            ['Sponsorisées',  Annonce::where('sponsorise', true)->count()],
            ['Total vues',    Annonce::sum('nb_vues')],
            ['Total contacts',Annonce::sum('nb_contacts')],
            [],
            ['--- VISITES ---'],
            ['Total',         Visite::count()],
            ['En attente',    Visite::where('statut', 'en_attente')->count()],
            ['Confirmées',    Visite::where('statut', 'confirmee')->count()],
            ['Terminées',     Visite::where('statut', 'terminee')->count()],
            ['Annulées',      Visite::where('statut', 'annulee')->count()],
            [],
            ['--- KYC ---'],
            ['Total soumis',  KycVerification::count()],
            ['En attente',    KycVerification::where('statut', 'en_attente')->count()],
            ['Approuvés',     KycVerification::where('statut', 'approuve')->count()],
            ['Rejetés',       KycVerification::where('statut', 'rejete')->count()],
        ];

        $csv = $this->genererCsvBrut($lignes);

        return $this->telecharger($csv, 'louwass_stats_' . now()->format('Ymd') . '.csv');
    }

    // ══════════════════════════════
    // HELPERS PRIVÉS
    // ══════════════════════════════

    // ── Générer un CSV avec en-têtes et données
    private function genererCsv(array $entetes, array $lignes): string
    {
        $output = fopen('php://temp', 'r+');

        // ── BOM UTF-8 pour Excel
        fputs($output, "\xEF\xBB\xBF");

        // ── En-têtes
        fputcsv($output, $entetes, ';');

        // ── Données
        foreach ($lignes as $ligne) {
            fputcsv($output, $ligne, ';');
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }

    // ── Générer un CSV brut (sans en-têtes fixes)
    private function genererCsvBrut(array $lignes): string
    {
        $output = fopen('php://temp', 'r+');
        fputs($output, "\xEF\xBB\xBF");

        foreach ($lignes as $ligne) {
            fputcsv($output, $ligne, ';');
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }

    // ── Retourner le fichier CSV en téléchargement
    private function telecharger(string $csv, string $nomFichier)
    {
        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nomFichier}\"",
            'Content-Length'      => strlen($csv),
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ]);
    }
}
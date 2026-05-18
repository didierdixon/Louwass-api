<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\KycVerification;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'nom', 'prenom', 'email', 'telephone',
        'password', 'role', 'avatar', 'whatsapp',
        'telephone_verifie', 'email_verifie', 'actif',
        'kyc_verifie', 'kyc_verifie_le', 'score_fiabilite','permissions','google_id','fcm_token',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    // ── Casts
    protected $casts = [
        'email_verified_at'         => 'datetime',
        'telephone_verifie'         => 'boolean',
        'email_verifie'             => 'boolean',
        'actif'                     => 'boolean',
        'kyc_verifie'               => 'boolean',    // ← nouveau
        'kyc_verifie_le'            => 'datetime',   // ← nouveau
        'preferences_notifications' => 'array',      // ← nouveau
        'password'                  => 'hashed',
         'permissions'              => 'array'
    ];

    // ── Helpers rôle
    public function isBailleur(): bool
    {
        return in_array($this->role, ['proprietaire', 'agence']);
    }

    public function isAdmin(): bool
{
    return in_array($this->role, ['admin', 'super_admin']);
}

public function isSuperAdmin(): bool
{
    return $this->role === 'super_admin';
}

public function hasPermission(string $permission): bool
{
    // Super admin a tous les droits
    if ($this->isSuperAdmin()) return true;

    // Admin normal : vérifier les permissions
    if ($this->role !== 'admin') return false;

    return in_array($permission, $this->permissions ?? []);
}

    public function isLocataire(): bool
    {
        return $this->role === 'locataire';
    }

    // ── Relations
    public function annonces(): HasMany
    {
        return $this->hasMany(Annonce::class);
    }

    public function favoris(): HasMany
    {
        return $this->hasMany(Favori::class);
    }

    public function annoncesEnFavori(): BelongsToMany
    {
        return $this->belongsToMany(Annonce::class, 'favoris')
                    ->withTimestamps();
    }

    public function visitesEnvoyees(): HasMany
    {
        return $this->hasMany(Visite::class, 'locataire_id');
    }

    public function visitesRecues(): HasMany
    {
        return $this->hasMany(Visite::class, 'proprietaire_id');
    }

        // ── Avis reçus (propriétaire)
    public function avisRecus(): HasMany
    {
        return $this->hasMany(AvisProprietaire::class, 'proprietaire_id');
    }

    // ── Avis donnés (locataire)
    public function avisDonnes(): HasMany
    {
        return $this->hasMany(AvisProprietaire::class, 'auteur_id');
    }

    // ── Note moyenne
    public function getNoteMoyenneAttribute(): float
    {
        return round(
            $this->avisRecus()
                ->where('statut', 'approuve')
                ->avg('note') ?? 0,
            1
        );
    }

    // ── Relation KYC
public function kyc(): HasMany
{
    return $this->hasMany(KycVerification::class);
}

public function kycActif()
{
    return $this->kyc()->latest()->first();
}

// ── Calcul des badges
public function getBadgesAttribute(): array
{
    $badges = [];

    if ($this->kyc_verifie) {
        $badges[] = [
            'code'   => 'kyc_verifie',
            'label'  => 'Identité vérifiée',
            'couleur'=> 'blue',
            'icone'  => 'shield-check',
        ];
    }

    if ($this->telephone_verifie) {
        $badges[] = [
            'code'   => 'telephone_verifie',
            'label'  => 'Téléphone vérifié',
            'couleur'=> 'green',
            'icone'  => 'phone-check',
        ];
    }

    if ($this->email_verifie) {
        $badges[] = [
            'code'   => 'email_verifie',
            'label'  => 'Email vérifié',
            'couleur'=> 'green',
            'icone'  => 'mail-check',
        ];
    }

    if ($this->isBailleur() && $this->note_moyenne >= 4.5 && $this->avisRecus()->count() >= 3) {
        $badges[] = [
            'code'   => 'bailleur_confiance',
            'label'  => 'Bailleur de confiance',
            'couleur'=> 'gold',
            'icone'  => 'star',
        ];
    }

    if ($this->score_fiabilite >= 80) {
        $badges[] = [
            'code'   => 'profil_complet',
            'label'  => 'Profil complet',
            'couleur'=> 'purple',
            'icone'  => 'user-check',
        ];
    }

    return $badges;
}

// ── Calculer le score de fiabilité
public function calculerScore(): int
{
    $score = 0;

    if ($this->telephone_verifie)  $score += 20;
    if ($this->email_verifie)      $score += 10;
    if ($this->kyc_verifie)        $score += 40;
    if ($this->avatar)             $score += 5;
    if ($this->whatsapp)           $score += 5;

    // Note moyenne
    $note = $this->note_moyenne;
    if ($note >= 4.5) $score += 20;
    elseif ($note >= 4.0) $score += 15;
    elseif ($note >= 3.5) $score += 10;
    elseif ($note >= 3.0) $score += 5;

    return min($score, 100);

}

public function abonnements()
    {
        return $this->hasMany(Abonnement::class);
    }

    public function abonnementActif()
    {
        return $this->hasOne(Abonnement::class)
            ->whereIn('statut', ['actif', 'essai'])
            ->where('fin', '>=', now()->toDateString())
            ->latest();
    }

    public function getPlanActif()
    {
        $abonnement = $this->abonnementActif;
        if ($abonnement) {
            return $abonnement->plan;
        }
        return Plan::where('slug', 'essentiel')->first();
    }

public function alertes()
    {
        return $this->hasMany(Alerte::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Modèle du compte utilisateur (table `utilisateur`).
 *
 * La table ne possède que `created_at` : pas de `updated_at` (UPDATED_AT = null).
 * Étend Authenticatable pour préparer l'authentification Sanctum de l'étape S1.
 */
class Utilisateur extends Authenticatable
{
    use HasApiTokens;

    /** La table ne contient pas de colonne updated_at. */
    public const UPDATED_AT = null;

    protected $table = 'utilisateur';

    protected $fillable = [
        'nom',
        'telephone',
        'email',
        'mot_de_passe',
        'role',
        'type_acheteur',
        'ville',
        'region',
        'adresse',
        'statut',
    ];

    protected $hidden = [
        'mot_de_passe',
    ];

    protected function casts(): array
    {
        return [
            // Le mot de passe est haché automatiquement à l'enregistrement.
            'mot_de_passe' => 'hashed',
            'created_at' => 'datetime',
        ];
    }

    /** Le mot de passe est stocké dans `mot_de_passe` (et non `password`). */
    public function getAuthPassword(): string
    {
        return $this->mot_de_passe;
    }

    // --- Relations ---

    public function profilProducteur(): HasOne
    {
        return $this->hasOne(ProfilProducteur::class, 'utilisateur_id');
    }

    /** Annonces publiées par cet utilisateur (en tant que producteur). */
    public function annonces(): HasMany
    {
        return $this->hasMany(Annonce::class, 'producteur_id');
    }

    /** Besoins d'achat créés par cet utilisateur (en tant qu'acheteur). */
    public function besoins(): HasMany
    {
        return $this->hasMany(Besoin::class, 'acheteur_id');
    }

    /** Commandes passées par cet utilisateur (en tant qu'acheteur). */
    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class, 'acheteur_id');
    }

    /** Propositions faites par cet utilisateur (en tant que producteur). */
    public function propositions(): HasMany
    {
        return $this->hasMany(Proposition::class, 'producteur_id');
    }

    public function avisEcrits(): HasMany
    {
        return $this->hasMany(Avis::class, 'auteur_id');
    }

    public function avisRecus(): HasMany
    {
        return $this->hasMany(Avis::class, 'destinataire_id');
    }

    public function signalementsEcrits(): HasMany
    {
        return $this->hasMany(Signalement::class, 'auteur_id');
    }

    /** Signalements visant ce compte. */
    public function comptesVises(): HasMany
    {
        return $this->hasMany(Signalement::class, 'compte_vise_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'utilisateur_id');
    }

    /** Actions d'administration effectuées par cet utilisateur. */
    public function journalActions(): HasMany
    {
        return $this->hasMany(JournalAction::class, 'admin_id');
    }
}

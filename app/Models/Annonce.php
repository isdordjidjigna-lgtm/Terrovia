<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Annonce de produit agricole (table `annonce`).
 * Seule table avec created_at + updated_at.
 */
class Annonce extends Model
{
    protected $table = 'annonce';

    protected $fillable = [
        'producteur_id',
        'categorie_id',
        'titre',
        'description',
        'quantite_disponible',
        'unite',
        'prix_unitaire',
        'quantite_min',
        'localite',
        'region',
        'date_disponibilite',
        'photo',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'quantite_disponible' => 'decimal:2',
            'prix_unitaire' => 'decimal:2',
            'quantite_min' => 'decimal:2',
            'date_disponibilite' => 'date',
        ];
    }

    public function producteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'producteur_id');
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'categorie_id');
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class, 'annonce_id');
    }

    public function propositions(): HasMany
    {
        return $this->hasMany(Proposition::class, 'annonce_id');
    }

    public function signalements(): HasMany
    {
        return $this->hasMany(Signalement::class, 'annonce_id');
    }
}

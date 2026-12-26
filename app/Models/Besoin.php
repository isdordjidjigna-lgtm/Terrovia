<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Besoin d'achat publié par un acheteur (table `besoin`).
 */
class Besoin extends Model
{
    /** La table ne contient pas de colonne updated_at. */
    public const UPDATED_AT = null;

    protected $table = 'besoin';

    protected $fillable = [
        'acheteur_id',
        'categorie_id',
        'produit',
        'description',
        'quantite',
        'unite',
        'lieu_livraison',
        'date_souhaitee',
        'budget_indicatif',
        'date_expiration',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:2',
            'budget_indicatif' => 'decimal:2',
            'date_souhaitee' => 'date',
            'date_expiration' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function acheteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'acheteur_id');
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'categorie_id');
    }

    public function propositions(): HasMany
    {
        return $this->hasMany(Proposition::class, 'besoin_id');
    }

    /**
     * Vrai si la date limite est dépassée (strictement avant aujourd'hui).
     * Un besoin échu est traité comme expiré même si la commande
     * besoins:expirer n'a pas encore tourné.
     */
    public function estExpire(): bool
    {
        return $this->date_expiration->lt(now()->startOfDay());
    }

    /** Besoins réellement ouverts : statut ouvert ET date limite non dépassée. */
    public function scopeOuvert($query)
    {
        return $query->where('statut', 'ouvert')
            ->whereDate('date_expiration', '>=', now()->toDateString());
    }
}

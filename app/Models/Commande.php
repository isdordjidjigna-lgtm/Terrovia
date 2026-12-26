<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Commande passée par un acheteur sur une annonce (table `commande`).
 */
class Commande extends Model
{
    /** La table ne contient pas de colonne updated_at. */
    public const UPDATED_AT = null;

    protected $table = 'commande';

    protected $fillable = [
        'reference',
        'acheteur_id',
        'annonce_id',
        'proposition_id',
        'quantite',
        'prix_convenu',
        'montant_indicatif',
        'statut',
        'motif',
        'accepted_at',
        'terminated_at',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:2',
            'prix_convenu' => 'decimal:2',
            'montant_indicatif' => 'decimal:2',
            'accepted_at' => 'datetime',
            'terminated_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function acheteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'acheteur_id');
    }

    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class, 'annonce_id');
    }

    public function proposition(): BelongsTo
    {
        return $this->belongsTo(Proposition::class, 'proposition_id');
    }

    /** Historique des changements de statut (RG08). */
    public function historiques(): HasMany
    {
        return $this->hasMany(HistoriqueCommande::class, 'commande_id');
    }

    public function avis(): HasMany
    {
        return $this->hasMany(Avis::class, 'commande_id');
    }
}

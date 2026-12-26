<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Proposition d'un producteur sur un besoin d'achat (table `proposition`).
 */
class Proposition extends Model
{
    /** La table ne contient pas de colonne updated_at. */
    public const UPDATED_AT = null;

    protected $table = 'proposition';

    protected $fillable = [
        'besoin_id',
        'producteur_id',
        'annonce_id',
        'quantite',
        'prix_unitaire',
        'message',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'decimal:2',
            'prix_unitaire' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function besoin(): BelongsTo
    {
        return $this->belongsTo(Besoin::class, 'besoin_id');
    }

    public function producteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'producteur_id');
    }

    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class, 'annonce_id');
    }

    /** Commande éventuellement créée si l'acheteur retient cette proposition. */
    public function commande(): HasOne
    {
        return $this->hasOne(Commande::class, 'proposition_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Avis laissé après une commande terminée (table `avis`).
 */
class Avis extends Model
{
    /** La table ne contient pas de colonne updated_at. */
    public const UPDATED_AT = null;

    protected $table = 'avis';

    protected $fillable = [
        'commande_id',
        'auteur_id',
        'destinataire_id',
        'note',
        'commentaire',
        'masque',
    ];

    protected function casts(): array
    {
        return [
            'note' => 'integer',
            'masque' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class, 'commande_id');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'auteur_id');
    }

    public function destinataire(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'destinataire_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Signalement d'une annonce ou d'un compte (table `signalement`).
 * Exactement une cible : annonce_id XOR compte_vise_id (CHECK SQL).
 */
class Signalement extends Model
{
    /** La table ne contient pas de colonne updated_at. */
    public const UPDATED_AT = null;

    protected $table = 'signalement';

    protected $fillable = [
        'auteur_id',
        'annonce_id',
        'compte_vise_id',
        'motif',
        'description',
        'statut',
        'decision_motif',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'auteur_id');
    }

    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class, 'annonce_id');
    }

    public function compteVise(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'compte_vise_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Journal des actions sensibles d'administration (table `journal_action`).
 * cible_id est polymorphe : voir la colonne cible_type.
 */
class JournalAction extends Model
{
    /** La table ne contient pas de colonne updated_at. */
    public const UPDATED_AT = null;

    protected $table = 'journal_action';

    protected $fillable = [
        'admin_id',
        'action',
        'cible_type',
        'cible_id',
        'motif',
    ];

    protected function casts(): array
    {
        return [
            'cible_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'admin_id');
    }
}

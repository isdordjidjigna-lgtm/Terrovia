<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Notification destinée à un utilisateur (table `notification`).
 */
class Notification extends Model
{
    /** La table ne contient pas de colonne updated_at. */
    public const UPDATED_AT = null;

    protected $table = 'notification';

    protected $fillable = [
        'utilisateur_id',
        'type',
        'message',
        'lu',
    ];

    protected function casts(): array
    {
        return [
            'lu' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }
}

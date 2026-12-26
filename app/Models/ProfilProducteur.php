<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Profil producteur (table `profil_producteur`, relation 1-1 avec utilisateur).
 * Aucune colonne de date dans le script SQL : timestamps désactivés.
 */
class ProfilProducteur extends Model
{
    public $timestamps = false;

    protected $table = 'profil_producteur';

    protected $fillable = [
        'utilisateur_id',
        'localite',
        'region',
        'description',
        'types_produits',
    ];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }
}

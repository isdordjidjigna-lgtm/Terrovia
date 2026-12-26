<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catégorie de produit agricole (table `categorie`).
 * Aucune colonne de date dans le script SQL : timestamps désactivés.
 */
class Categorie extends Model
{
    public $timestamps = false;

    protected $table = 'categorie';

    protected $fillable = [
        'nom',
        'description',
    ];

    public function annonces(): HasMany
    {
        return $this->hasMany(Annonce::class, 'categorie_id');
    }

    public function besoins(): HasMany
    {
        return $this->hasMany(Besoin::class, 'categorie_id');
    }
}

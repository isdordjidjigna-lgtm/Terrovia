<?php

namespace App\Policies;

use App\Models\Annonce;
use App\Models\Utilisateur;

/**
 * Règle RG05 : seul le propriétaire d'une annonce peut la modifier,
 * ajuster son stock, y ajouter une photo ou la retirer.
 */
class AnnoncePolicy
{
    public function update(Utilisateur $utilisateur, Annonce $annonce): bool
    {
        return $utilisateur->id === $annonce->producteur_id;
    }

    public function updateQuantite(Utilisateur $utilisateur, Annonce $annonce): bool
    {
        return $utilisateur->id === $annonce->producteur_id;
    }

    public function uploadPhoto(Utilisateur $utilisateur, Annonce $annonce): bool
    {
        return $utilisateur->id === $annonce->producteur_id;
    }

    public function delete(Utilisateur $utilisateur, Annonce $annonce): bool
    {
        return $utilisateur->id === $annonce->producteur_id;
    }
}

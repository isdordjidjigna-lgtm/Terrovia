<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder principal : catégories, comptes utilisateurs, annonces.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorieSeeder::class,
            UtilisateurSeeder::class,
            AnnonceSeeder::class,
        ]);
    }
}

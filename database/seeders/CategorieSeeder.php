<?php

namespace Database\Seeders;

use App\Models\Categorie;
use Illuminate\Database\Seeder;

/**
 * Catégories de produits agricoles (jeu de données de démonstration).
 */
class CategorieSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['nom' => 'Légumes', 'description' => 'Légumes frais de saison'],
            ['nom' => 'Fruits', 'description' => 'Fruits frais et tropicaux'],
            ['nom' => 'Céréales', 'description' => 'Céréales et cultures vivrières'],
            ['nom' => 'Tubercules', 'description' => 'Tubercules et racines'],
            ['nom' => 'Légumineuses', 'description' => 'Légumineuses et oléagineux'],
            ['nom' => 'Élevage', 'description' => 'Produits de l’élevage'],
            ['nom' => 'Produits transformés', 'description' => 'Produits agricoles transformés'],
        ];

        foreach ($categories as $categorie) {
            Categorie::firstOrCreate(['nom' => $categorie['nom']], $categorie);
        }
    }
}

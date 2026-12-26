<?php

namespace Database\Seeders;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;

/**
 * Six annonces réalistes de produits togolais.
 */
class AnnonceSeeder extends Seeder
{
    public function run(): void
    {
        $producteur1 = Utilisateur::where('email', 'producteur1@terrovia.tg')->firstOrFail();
        $producteur2 = Utilisateur::where('email', 'producteur2@terrovia.tg')->firstOrFail();

        $annonces = [
            [
                'producteur_id' => $producteur1->id,
                'categorie' => 'Tubercules',
                'titre' => 'Igname frais de Kpalimé',
                'description' => 'Igname de qualité supérieure, récolté cette semaine. Tubercule ferme, sans blessure, idéal pour la cuisine et la transformation.',
                'quantite_disponible' => 500,
                'unite' => 'kg',
                'prix_unitaire' => 450,
                'quantite_min' => 50,
                'localite' => 'Kpalimé',
                'region' => 'Plateaux',
                'date_disponibilite' => now()->addDays(5)->toDateString(),
            ],
            [
                'producteur_id' => $producteur1->id,
                'categorie' => 'Légumes',
                'titre' => 'Tomate fraîche en régime',
                'description' => 'Tomates juteuses de pleine saison, vendues au poids. Récolte du matin, livraison possible sur Lomé à discuter.',
                'quantite_disponible' => 300,
                'unite' => 'kg',
                'prix_unitaire' => 500,
                'quantite_min' => 20,
                'localite' => 'Kpalimé',
                'region' => 'Plateaux',
                'date_disponibilite' => now()->addDays(3)->toDateString(),
            ],
            [
                'producteur_id' => $producteur2->id,
                'categorie' => 'Céréales',
                'titre' => 'Maïs grain sec',
                'description' => 'Maïs grain sec, bien séché après récolte. Disponible en sacs de 50 kg ou au kilo pour les petites quantités.',
                'quantite_disponible' => 2000,
                'unite' => 'kg',
                'prix_unitaire' => 180,
                'quantite_min' => 100,
                'localite' => 'Dapaong',
                'region' => 'Savanes',
                'date_disponibilite' => now()->addDays(7)->toDateString(),
            ],
            [
                'producteur_id' => $producteur2->id,
                'categorie' => 'Légumes',
                'titre' => 'Piment sec de Dapaong',
                'description' => 'Piment sec de la région des Savanes, séché au soleil. Saveur forte, très demandé par les restaurants.',
                'quantite_disponible' => 50,
                'unite' => 'kg',
                'prix_unitaire' => 1200,
                'quantite_min' => 5,
                'localite' => 'Dapaong',
                'region' => 'Savanes',
                'date_disponibilite' => now()->addDays(10)->toDateString(),
            ],
            [
                'producteur_id' => $producteur2->id,
                'categorie' => 'Tubercules',
                'titre' => 'Manioc frais',
                'description' => 'Manioc frais de première qualité, parfait pour la préfecture et la transformation en attiéké.',
                'quantite_disponible' => 800,
                'unite' => 'kg',
                'prix_unitaire' => 200,
                'quantite_min' => 100,
                'localite' => 'Dapaong',
                'region' => 'Savanes',
                'date_disponibilite' => now()->addDays(4)->toDateString(),
            ],
            [
                'producteur_id' => $producteur1->id,
                'categorie' => 'Produits transformés',
                'titre' => 'Huile de palme artisanale',
                'description' => 'Huile de palme rouge artisanale, pressée traditionnellement. Bidons de 5 litres, qualité restaurant.',
                'quantite_disponible' => 40,
                'unite' => 'bidon',
                'prix_unitaire' => 2800,
                'quantite_min' => 5,
                'localite' => 'Kpalimé',
                'region' => 'Plateaux',
                'date_disponibilite' => now()->addDays(14)->toDateString(),
            ],
        ];

        foreach ($annonces as $donnees) {
            $categorie = Categorie::where('nom', $donnees['categorie'])->firstOrFail();
            unset($donnees['categorie']);

            Annonce::firstOrCreate(
                ['titre' => $donnees['titre'], 'producteur_id' => $donnees['producteur_id']],
                [...$donnees, 'categorie_id' => $categorie->id, 'statut' => 'active']
            );
        }
    }
}

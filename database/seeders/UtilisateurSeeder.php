<?php

namespace Database\Seeders;

use App\Models\ProfilProducteur;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;

/**
 * Comptes de démonstration : 1 administrateur, 2 producteurs (avec profil),
 * 2 acheteurs. Les mots de passe sont hachés par le cast 'hashed' du modèle.
 */
class UtilisateurSeeder extends Seeder
{
    public function run(): void
    {
        // --- Administrateur ---
        Utilisateur::firstOrCreate(
            ['email' => 'admin@terrovia.tg'],
            [
                'nom' => 'Administrateur Terrovia',
                'telephone' => '+22890000001',
                'mot_de_passe' => 'Admin2026!',
                'role' => 'admin',
                'ville' => 'Lomé',
                'region' => 'Maritime',
                'adresse' => 'Boulevard du 13 Janvier, Lomé',
                'statut' => 'actif',
            ]
        );

        // --- Producteurs (avec profil_producteur) ---
        $producteurs = [
            [
                'email' => 'producteur1@terrovia.tg',
                'nom' => 'Kossi Agbeko',
                'telephone' => '+22891112233',
                'ville' => 'Kpalimé',
                'region' => 'Plateaux',
                'adresse' => 'Quartier Agodessé, Kpalimé',
                'profil' => [
                    'localite' => 'Kpalimé',
                    'region' => 'Plateaux',
                    'description' => 'Producteur maraîcher familial cultivant légumes et tubercules sur les hauteurs de Kpalimé.',
                    'types_produits' => 'Légumes, tubercules',
                ],
            ],
            [
                'email' => 'producteur2@terrovia.tg',
                'nom' => 'Akossiwa Mensah',
                'telephone' => '+22892223344',
                'ville' => 'Dapaong',
                'region' => 'Savanes',
                'adresse' => 'Centre-ville, Dapaong',
                'profil' => [
                    'localite' => 'Dapaong',
                    'region' => 'Savanes',
                    'description' => 'Productrice de céréales et maraîchère dans la région des Savanes.',
                    'types_produits' => 'Céréales, légumes',
                ],
            ],
        ];

        foreach ($producteurs as $donnees) {
            $profil = $donnees['profil'];
            unset($donnees['profil']);

            $utilisateur = Utilisateur::firstOrCreate(
                ['email' => $donnees['email']],
                [
                    ...$donnees,
                    'mot_de_passe' => 'Producteur2026!',
                    'role' => 'producteur',
                    'statut' => 'actif',
                ]
            );

            ProfilProducteur::firstOrCreate(
                ['utilisateur_id' => $utilisateur->id],
                $profil
            );
        }

        // --- Acheteurs ---
        $acheteurs = [
            [
                'email' => 'acheteur1@terrovia.tg',
                'nom' => 'Restaurant Le Baobab',
                'telephone' => '+22893334455',
                'type_acheteur' => 'restaurant',
                'ville' => 'Lomé',
                'region' => 'Maritime',
                'adresse' => 'Rue de la Paix, Lomé',
            ],
            [
                'email' => 'acheteur2@terrovia.tg',
                'nom' => 'Koffi Mensah',
                'telephone' => '+22894445566',
                'type_acheteur' => 'particulier',
                'ville' => 'Sokodé',
                'region' => 'Centrale',
                'adresse' => 'Quartier Assouri, Sokodé',
            ],
        ];

        foreach ($acheteurs as $donnees) {
            Utilisateur::firstOrCreate(
                ['email' => $donnees['email']],
                [
                    ...$donnees,
                    'mot_de_passe' => 'Acheteur2026!',
                    'role' => 'acheteur',
                    'statut' => 'actif',
                ]
            );
        }
    }
}

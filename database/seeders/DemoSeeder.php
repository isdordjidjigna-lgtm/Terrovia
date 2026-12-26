<?php

namespace Database\Seeders;

use App\Models\Annonce;
use App\Models\Avis;
use App\Models\Besoin;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\HistoriqueCommande;
use App\Models\JournalAction;
use App\Models\Notification;
use App\Models\Proposition;
use App\Models\Signalement;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;

/**
 * Jeu de données de démonstration pour le jury (S6).
 * Lance : php artisan db:seed --class=DemoSeeder
 * Tous les comptes utilisent le mot de passe « Demo2026! ».
 * Données fictives non sensibles, noms togolais plausibles.
 */
class DemoSeeder extends Seeder
{
    private const MDP = 'Demo2026!';

    public function run(): void
    {
        $this->call([CategorieSeeder::class]);

        // --- Comptes : 1 admin, 5 producteurs, 6 acheteurs ---
        $admin = Utilisateur::firstOrCreate(
            ['email' => 'admin@terrovia.tg'],
            ['nom' => 'Kossi Mensah', 'mot_de_passe' => self::MDP, 'role' => 'admin', 'ville' => 'Lomé', 'region' => 'Maritime', 'statut' => 'actif'],
        );

        $producteurs = collect([
            ['Kossi Agbeko', 'Plateaux', 'Kpalimé'], ['Afi Mensah', 'Maritime', 'Lomé'],
            ['Yao Lawson', 'Centrale', 'Sokodé'], ['Akouvi Edoh', 'Plateaux', 'Atakpamé'],
            ['Kodjo Savi', 'Savanes', 'Dapaong'],
        ])->map(function ($d, $i) {
            $u = Utilisateur::firstOrCreate(
                ['email' => "producteur{$i}@demo.tg"],
                ['nom' => $d[0], 'mot_de_passe' => self::MDP, 'role' => 'producteur', 'ville' => $d[2], 'region' => $d[1], 'statut' => 'actif'],
            );
            $u->profilProducteur()->firstOrCreate([
                'localite' => $d[2], 'region' => $d[1],
                'description' => "Producteur installé à {$d[2]}", 'types_produits' => 'Produits frais',
            ]);
            return $u;
        });

        $acheteurs = collect([
            ['Restaurant Le Baobab', 'restaurant', 'Lomé', 'Maritime'],
            ['Mama Ama', 'particulier', 'Kpalimé', 'Plateaux'],
            ['Marché Central SARL', 'grossiste', 'Lomé', 'Maritime'],
            ['Cantine Scolaire Saint-Joseph', 'cooperative', 'Sokodé', 'Centrale'],
            ['Commissariat du 2e arrondissement', 'restaurant', 'Lomé', 'Maritime'],
            ['Ablavi Togbe', 'particulier', 'Atakpamé', 'Plateaux'],
        ])->map(fn ($d, $i) => Utilisateur::firstOrCreate(
            ['email' => "acheteur{$i}@demo.tg"],
            ['nom' => $d[0], 'mot_de_passe' => self::MDP, 'role' => 'acheteur', 'type_acheteur' => $d[1], 'ville' => $d[2], 'region' => $d[3], 'statut' => 'actif'],
        ));

        // --- 25 annonces variées ---
        $produits = [
            ['Igname', 'Tubercules', 'kg', 350], ['Manioc', 'Tubercules', 'kg', 250],
            ['Maïs grain', 'Céréales', 'sac', 12000], ['Tomate', 'Légumes', 'kg', 450],
            ['Piment', 'Légumes', 'kg', 800], ['Huile de palme', 'Produits transformés', 'litre', 1200],
            ['Riz local', 'Céréales', 'sac', 18000], ['Banane plantain', 'Fruits', 'régime', 1500],
            ['Arachide', 'Légumineuses', 'kg', 600], ['Soja', 'Légumineuses', 'sac', 22000],
            ['Poisson fumé', 'Élevage', 'kg', 4000], ['Œufs', 'Élevage', 'unité', 150],
            ['Attiéké', 'Produits transformés', 'kg', 900], ['Gari', 'Produits transformés', 'kg', 500],
        ];
        $annonces = collect();
        for ($i = 0; $i < 25; $i++) {
            [$nom, $catNom, $unite, $prix] = $produits[$i % count($produits)];
            $prod = $producteurs[$i % $producteurs->count()];
            $regions = ['Maritime', 'Plateaux', 'Centrale', 'Savanes'];
            $annonces->push(Annonce::firstOrCreate(
                ['titre' => "{$nom} frais - lot {$i}", 'producteur_id' => $prod->id],
                [
                    'categorie_id' => Categorie::where('nom', $catNom)->value('id'),
                    'description' => "{$nom} de qualité, produit à {$prod->ville}.",
                    'quantite_disponible' => 50 + ($i * 13) % 400,
                    'unite' => $unite, 'prix_unitaire' => $prix + ($i % 5) * 50,
                    'quantite_min' => 5, 'localite' => $prod->ville,
                    'region' => $regions[$i % 4], 'date_disponibilite' => now()->addDays(3)->toDateString(),
                    'statut' => $i === 24 ? 'epuisee' : 'active',
                ],
            ));
        }

        // --- 10 commandes dans tous les statuts ---
        $statuts = ['en_attente', 'acceptee', 'refusee', 'annulee', 'terminee'];
        for ($i = 0; $i < 10; $i++) {
            $statut = $statuts[$i % 5];
            $annonce = $annonces[$i % $annonces->count()];
            $acheteur = $acheteurs[$i % $acheteurs->count()];
            $c = Commande::firstOrCreate(
                ['reference' => "DEMO-CMD-{$i}"],
                [
                    'acheteur_id' => $acheteur->id, 'annonce_id' => $annonce->id,
                    'quantite' => 10 + $i * 5, 'prix_convenu' => in_array($statut, ['acceptee', 'terminee']) ? $annonce->prix_unitaire : null,
                    'montant_indicatif' => (10 + $i * 5) * $annonce->prix_unitaire,
                    'statut' => $statut,
                    'accepted_at' => in_array($statut, ['acceptee', 'terminee']) ? now()->subDays(2) : null,
                    'terminated_at' => $statut === 'terminee' ? now()->subDay() : null,
                ],
            );
            HistoriqueCommande::firstOrCreate(
                ['commande_id' => $c->id, 'nouveau_statut' => $statut],
                ['ancien_statut' => 'aucune', 'motif' => 'Donnée de démonstration'],
            );
        }

        // --- 4 besoins avec propositions ---
        for ($i = 0; $i < 4; $i++) {
            $besoin = Besoin::firstOrCreate(
                ['produit' => "Besoin démo {$i}"],
                [
                    'acheteur_id' => $acheteurs[$i]->id,
                    'categorie_id' => Categorie::inRandomOrder()->value('id'),
                    'description' => 'Besoin de démonstration jury',
                    'quantite' => 100 + $i * 50, 'unite' => 'kg',
                    'lieu_livraison' => $acheteurs[$i]->ville.', '.$acheteurs[$i]->region,
                    'date_souhaitee' => now()->addDays(10)->toDateString(),
                    'date_expiration' => now()->addDays(5)->toDateString(),
                    'statut' => 'ouvert',
                ],
            );
            Proposition::firstOrCreate(
                ['besoin_id' => $besoin->id, 'producteur_id' => $producteurs[$i % 5]->id],
                [
                    'annonce_id' => $annonces[$i]->id, 'quantite' => 80,
                    'prix_unitaire' => $annonces[$i]->prix_unitaire, 'message' => 'Disponible rapidement.',
                    'statut' => 'en_attente',
                ],
            );
        }

        // --- Avis, signalements, journal, notifications ---
        $commandeTerminee = Commande::where('statut', 'terminee')->first();
        if ($commandeTerminee) {
            Avis::firstOrCreate(
                ['commande_id' => $commandeTerminee->id, 'auteur_id' => $commandeTerminee->acheteur_id],
                ['destinataire_id' => $commandeTerminee->annonce->producteur_id, 'note' => 5, 'commentaire' => 'Excellent service, produit conforme.'],
            );
        }
        Signalement::firstOrCreate(
            ['auteur_id' => $acheteurs[1]->id, 'annonce_id' => $annonces[3]->id],
            ['motif' => 'Prix à vérifier', 'description' => 'Prix affiché différent du marché local.', 'statut' => 'ouvert'],
        );
        JournalAction::firstOrCreate(
            ['action' => 'demo_initialisation', 'cible_type' => 'utilisateur', 'cible_id' => $admin->id],
            ['admin_id' => $admin->id, 'motif' => 'Chargement du jeu de données de démonstration'],
        );
        Notification::firstOrCreate(
            ['utilisateur_id' => $acheteurs[0]->id, 'type' => 'demo'],
            ['message' => 'Bienvenue sur Terrovia — jeu de données de démonstration.', 'lu' => false],
        );

        $this->command->info('DemoSeeder : données de démonstration chargées (mot de passe : '.self::MDP.')');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests du catalogue public et du détail d'annonce (S2).
 */
class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    private function producteur(): Utilisateur
    {
        $u = Utilisateur::firstOrCreate(
            ['email' => 'prod@test.tg'],
            [
                'nom' => 'Producteur Test',
                'telephone' => '+22890000001',
                'mot_de_passe' => 'x',
                'role' => 'producteur',
                'ville' => 'Kpalimé',
                'region' => 'Plateaux',
                'adresse' => 'Adresse secrète',
                'statut' => 'actif',
            ]
        );
        $u->profilProducteur()->firstOrCreate(
            ['utilisateur_id' => $u->id],
            [
                'localite' => 'Kpalimé', 'region' => 'Plateaux',
                'description' => 'Producteur maraîcher familial', 'types_produits' => 'Légumes',
            ]
        );
        return $u;
    }

    private function annonce(array $surcharge = []): Annonce
    {
        $producteur = $this->producteur();
        $categorie = Categorie::firstOrCreate(['nom' => 'Légumes']);

        return Annonce::create(array_merge([
            'producteur_id' => $producteur->id,
            'categorie_id' => $categorie->id,
            'titre' => 'Tomate fraîche',
            'description' => 'Tomates de saison',
            'quantite_disponible' => 100,
            'unite' => 'kg',
            'prix_unitaire' => 500,
            'quantite_min' => 10,
            'localite' => 'Kpalimé',
            'region' => 'Plateaux',
            'date_disponibilite' => '2026-12-30',
            'statut' => 'active',
        ], $surcharge));
    }

    public function test_categories_retournees(): void
    {
        Categorie::create(['nom' => 'Fruits']);
        $this->getJson('/api/categories')->assertOk()->assertJsonCount(1, 'categories');
    }

    public function test_catalogue_affiche_seulement_les_disponibles(): void
    {
        $this->annonce();
        $this->annonce(['titre' => 'Stock zéro', 'quantite_disponible' => 0, 'statut' => 'active']);
        $this->annonce(['titre' => 'Épuisée', 'statut' => 'epuisee']);
        $this->annonce(['titre' => 'Retirée', 'statut' => 'retiree']);
        $this->annonce(['titre' => 'Masquée', 'statut' => 'masquee']);

        $reponse = $this->getJson('/api/annonces')->assertOk();
        $this->assertCount(1, $reponse->json('data'));
        $this->assertSame('Tomate fraîche', $reponse->json('data.0.titre'));
    }

    public function test_recherche_par_nom_q(): void
    {
        $this->annonce();
        $this->annonce(['titre' => 'Igname frais']);

        $this->getJson('/api/annonces?q=igname')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titre', 'Igname frais');
    }

    public function test_filtre_par_categorie(): void
    {
        $legumes = Categorie::create(['nom' => 'Légumes']);
        $fruits = Categorie::create(['nom' => 'Fruits']);
        $this->annonce(['categorie_id' => $legumes->id]);
        $this->annonce(['titre' => 'Mangue', 'categorie_id' => $fruits->id]);

        $this->getJson("/api/annonces?categorie_id={$legumes->id}")->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_filtres_region_localite_prix_quantite(): void
    {
        $this->annonce(); // Kpalimé, Plateaux, 500/kg, 100kg
        $this->annonce(['titre' => 'Autre', 'localite' => 'Dapaong', 'region' => 'Savanes',
            'prix_unitaire' => 200, 'quantite_disponible' => 50]);

        $this->getJson('/api/annonces?region=Savanes')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/annonces?localite=Dapaong')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/annonces?prix_min=400')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/annonces?prix_max=300')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/annonces?quantite_min=80')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/annonces?prix_min=600&prix_max=100')->assertUnprocessable();
    }

    public function test_tri_date_et_prix(): void
    {
        $this->annonce(['titre' => 'Prix bas', 'prix_unitaire' => 100]);
        $this->annonce(['titre' => 'Prix haut', 'prix_unitaire' => 900]);

        $this->getJson('/api/annonces?tri=prix_asc')->assertOk()
            ->assertJsonPath('data.0.titre', 'Prix bas');
        $this->getJson('/api/annonces?tri=prix_desc')->assertOk()
            ->assertJsonPath('data.0.titre', 'Prix haut');
        $this->getJson('/api/annonces?tri=date_desc')->assertOk();
    }

    public function test_tri_inconnu_refuse_422(): void
    {
        $this->getJson('/api/annonces?tri=;DROP TABLE annonce;--')->assertUnprocessable();
        $this->getJson('/api/annonces?tri=prix_unitaire DESC; DELETE')->assertUnprocessable();
    }

    public function test_detail_sans_coordonnees_privees(): void
    {
        $annonce = $this->annonce();

        $reponse = $this->getJson("/api/annonces/{$annonce->id}")->assertOk();

        $contenu = $reponse->getContent();
        $this->assertStringNotContainsString('+22890000001', $contenu);
        $this->assertStringNotContainsString('prod@test.tg', $contenu);
        $this->assertStringNotContainsString('Adresse secrète', $contenu);
        $this->assertStringNotContainsString('mot_de_passe', $contenu);

        $this->assertSame('Producteur Test', $reponse->json('annonce.producteur.nom'));
        $this->assertSame('Kpalimé', $reponse->json('annonce.producteur.ville'));
        $this->assertSame('Producteur maraîcher familial', $reponse->json('annonce.producteur.profil.description'));
    }

    public function test_detail_annonce_non_active_404(): void
    {
        $annonce = $this->annonce(['statut' => 'masquee']);
        $this->getJson("/api/annonces/{$annonce->id}")->assertNotFound();
    }

    public function test_injection_sql_dans_q_sans_effet(): void
    {
        $this->annonce();
        $this->annonce(['titre' => 'Igname']);

        // La charge utile est traitée comme du texte littéral.
        $reponse = $this->getJson("/api/annonces?q=".urlencode("' OR 1=1 --"))->assertOk();
        $this->assertCount(0, $reponse->json('data'));
        $this->assertDatabaseHas('annonce', ['titre' => 'Tomate fraîche']);
    }

    public function test_xss_dans_description_stocke_et_non_execute(): void
    {
        $this->annonce(['description' => '<script>alert(1)</script>']);

        $reponse = $this->getJson('/api/annonces')->assertOk();
        // Le texte est stocké tel quel ; c'est le front qui l'échappe à l'affichage.
        $this->assertSame('<script>alert(1)</script>', $reponse->json('data.0.description'));
    }

    public function test_pagination_12_par_page(): void
    {
        for ($i = 0; $i < 13; $i++) {
            $this->annonce(['titre' => 'A'.$i]);
        }

        $this->getJson('/api/annonces')->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('total', 13);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Besoin;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Proposition;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests des besoins d'achat et propositions (S4).
 */
class BesoinTest extends TestCase
{
    use RefreshDatabase;

    private function producteur(string $email = 'prod@test.tg'): Utilisateur
    {
        $u = Utilisateur::create([
            'nom' => 'Producteur Test', 'email' => $email,
            'telephone' => '90'.random_int(10000000, 99999999), 'mot_de_passe' => 'MotDePasse2026',
            'role' => 'producteur', 'ville' => 'Kpalimé', 'region' => 'Plateaux', 'statut' => 'actif',
        ]);
        $u->profilProducteur()->create(['localite' => 'Kpalimé', 'region' => 'Plateaux']);
        return $u;
    }

    private function acheteur(string $email = 'ach@test.tg'): Utilisateur
    {
        return Utilisateur::create([
            'nom' => 'Acheteur Test', 'email' => $email,
            'telephone' => '91'.random_int(10000000, 99999999), 'mot_de_passe' => 'MotDePasse2026',
            'role' => 'acheteur', 'type_acheteur' => 'restaurant',
            'ville' => 'Lomé', 'region' => 'Maritime', 'statut' => 'actif',
        ]);
    }

    private function categorieId(): int
    {
        return Categorie::firstOrCreate(['nom' => 'Légumes'], ['description' => 'test'])->id;
    }

    private function annonceDe(Utilisateur $producteur, float $stock = 100, float $prix = 400): Annonce
    {
        return Annonce::create([
            'producteur_id' => $producteur->id, 'categorie_id' => $this->categorieId(),
            'titre' => 'Tomate fraîche', 'description' => 'desc',
            'quantite_disponible' => $stock, 'unite' => 'kg',
            'prix_unitaire' => $prix, 'quantite_min' => 1,
            'localite' => 'Kpalimé', 'region' => 'Plateaux',
            'date_disponibilite' => '2026-12-30', 'statut' => 'active',
        ]);
    }

    private function besoinDe(Utilisateur $acheteur, array $surcharge = []): Besoin
    {
        return Besoin::create(array_merge([
            'acheteur_id' => $acheteur->id, 'categorie_id' => $this->categorieId(),
            'produit' => 'Tomates', 'quantite' => 200, 'unite' => 'kg',
            'lieu_livraison' => 'Lomé', 'date_souhaitee' => now()->addDays(10)->toDateString(),
            'date_expiration' => now()->addDays(5)->toDateString(), 'statut' => 'ouvert',
        ], $surcharge));
    }

    private function payloadBesoin(array $s = []): array
    {
        return array_merge([
            'produit' => 'Maïs grain', 'categorie_id' => $this->categorieId(),
            'quantite' => 500, 'unite' => 'kg', 'lieu_livraison' => 'Dapaong, Savanes',
            'date_souhaitee' => now()->addDays(10)->toDateString(),
            'date_expiration' => now()->addDays(5)->toDateString(),
            'budget_indicatif' => 150000,
        ], $s);
    }

    private function propositionDe(Besoin $besoin, Utilisateur $producteur, Annonce $annonce, float $qte = 100): Proposition
    {
        return Proposition::create([
            'besoin_id' => $besoin->id, 'producteur_id' => $producteur->id,
            'annonce_id' => $annonce->id, 'quantite' => $qte,
            'prix_unitaire' => 350, 'message' => 'Disponible sous 3 jours.', 'statut' => 'en_attente',
        ]);
    }

    // --- Création de besoin ---

    public function test_creation_besoin_valide(): void
    {
        Sanctum::actingAs($this->acheteur());
        $this->postJson('/api/besoins', $this->payloadBesoin())
            ->assertCreated()
            ->assertJsonPath('besoin.statut', 'ouvert');
        $this->assertDatabaseHas('besoin', ['produit' => 'Maïs grain', 'statut' => 'ouvert']);
    }

    public function test_date_limite_dans_le_passe_refusee(): void
    {
        Sanctum::actingAs($this->acheteur());
        $this->postJson('/api/besoins', $this->payloadBesoin([
            'date_expiration' => now()->subDay()->toDateString(),
        ]))->assertUnprocessable()->assertJsonValidationErrors('date_expiration');
    }

    public function test_creation_besoin_refusee_au_producteur(): void
    {
        Sanctum::actingAs($this->producteur());
        $this->postJson('/api/besoins', $this->payloadBesoin())->assertForbidden();
    }

    public function test_annulation_sans_motif_422_avec_motif_ok(): void
    {
        $acheteur = $this->acheteur();
        $besoin = $this->besoinDe($acheteur);

        Sanctum::actingAs($acheteur);
        $this->patchJson("/api/besoins/{$besoin->id}/annuler", [])
            ->assertUnprocessable()->assertJsonValidationErrors('motif');

        $this->patchJson("/api/besoins/{$besoin->id}/annuler", ['motif' => 'Plus nécessaire'])
            ->assertOk();
        $this->assertSame('annule', $besoin->fresh()->statut);
    }

    public function test_annulation_besoin_d_un_autre_403(): void
    {
        $besoin = $this->besoinDe($this->acheteur());
        Sanctum::actingAs($this->acheteur('autre@test.tg'));
        $this->patchJson("/api/besoins/{$besoin->id}/annuler", ['motif' => 'Non'])
            ->assertForbidden();
    }

    // --- Propositions ---

    public function test_proposition_sur_besoin_ouvert_ok(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $besoin = $this->besoinDe($acheteur);
        $annonce = $this->annonceDe($producteur);

        Sanctum::actingAs($producteur);
        $this->postJson("/api/besoins/{$besoin->id}/propositions", [
            'annonce_id' => $annonce->id, 'quantite' => 100, 'prix_unitaire' => 380, 'message' => 'OK',
        ])->assertCreated();

        $this->assertDatabaseHas('proposition', [
            'besoin_id' => $besoin->id, 'producteur_id' => $producteur->id, 'statut' => 'en_attente',
        ]);
        $this->assertDatabaseHas('notification', ['utilisateur_id' => $acheteur->id, 'type' => 'proposition_recue']);
    }

    public function test_double_proposition_409(): void
    {
        $producteur = $this->producteur();
        $besoin = $this->besoinDe($this->acheteur());
        $annonce = $this->annonceDe($producteur);
        $this->propositionDe($besoin, $producteur, $annonce);

        Sanctum::actingAs($producteur);
        $this->postJson("/api/besoins/{$besoin->id}/propositions", [
            'annonce_id' => $annonce->id, 'quantite' => 50, 'prix_unitaire' => 300,
        ])->assertStatus(409);
    }

    public function test_proposition_sur_besoin_expire_409(): void
    {
        $producteur = $this->producteur();
        $besoin = $this->besoinDe($this->acheteur(), ['date_expiration' => now()->subDay()->toDateString()]);
        $annonce = $this->annonceDe($producteur);

        Sanctum::actingAs($producteur);
        $this->postJson("/api/besoins/{$besoin->id}/propositions", [
            'annonce_id' => $annonce->id, 'quantite' => 50, 'prix_unitaire' => 300,
        ])->assertStatus(409);
    }

    public function test_proposition_avec_annonce_d_un_autre_403(): void
    {
        $producteur = $this->producteur();
        $autre = $this->producteur('prod2@test.tg');
        $besoin = $this->besoinDe($this->acheteur());
        $annonceAutre = $this->annonceDe($autre);

        Sanctum::actingAs($producteur);
        $this->postJson("/api/besoins/{$besoin->id}/propositions", [
            'annonce_id' => $annonceAutre->id, 'quantite' => 50, 'prix_unitaire' => 300,
        ])->assertForbidden();
    }

    public function test_proposition_quantite_superieure_au_stock_422(): void
    {
        $producteur = $this->producteur();
        $besoin = $this->besoinDe($this->acheteur());
        $annonce = $this->annonceDe($producteur, 30);

        Sanctum::actingAs($producteur);
        $this->postJson("/api/besoins/{$besoin->id}/propositions", [
            'annonce_id' => $annonce->id, 'quantite' => 500, 'prix_unitaire' => 300,
        ])->assertUnprocessable();
    }

    public function test_catalogue_besoins_ouverts_filtres_et_pas_de_coordonnees(): void
    {
        $producteur = $this->producteur();
        $this->besoinDe($this->acheteur(), ['produit' => 'Tomates']);
        $this->besoinDe($this->acheteur('a2@test.tg'), ['produit' => 'Riz', 'date_expiration' => now()->subDay()->toDateString()]);

        Sanctum::actingAs($producteur);
        $reponse = $this->getJson('/api/besoins?q=Tom')->assertOk();
        $this->assertCount(1, $reponse->json('data'));
        $this->assertArrayNotHasKey('telephone', $reponse->json('data.0.acheteur'));
        $this->assertArrayNotHasKey('email', $reponse->json('data.0.acheteur'));
    }

    public function test_propositions_visibles_par_le_seul_proprietaire_du_besoin(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $besoin = $this->besoinDe($acheteur);
        $this->propositionDe($besoin, $producteur, $this->annonceDe($producteur));

        Sanctum::actingAs($this->acheteur('autre@test.tg'));
        $this->getJson("/api/besoins/{$besoin->id}/propositions")->assertForbidden();

        Sanctum::actingAs($acheteur);
        $this->getJson("/api/besoins/{$besoin->id}/propositions")->assertOk()
            ->assertJsonCount(1, 'propositions');
    }

    // --- Retenir ---

    public function test_retenir_cree_commande_et_clot_le_besoin(): void
    {
        $producteur = $this->producteur();
        $producteur2 = $this->producteur('prod2@test.tg');
        $acheteur = $this->acheteur();
        $besoin = $this->besoinDe($acheteur);
        $annonce = $this->annonceDe($producteur, 100);
        $prop = $this->propositionDe($besoin, $producteur, $annonce, 50);
        $autreProp = $this->propositionDe($besoin, $producteur2, $this->annonceDe($producteur2), 80);

        Sanctum::actingAs($acheteur);
        $this->patchJson("/api/propositions/{$prop->id}/retenir")->assertCreated();

        $commande = Commande::where('proposition_id', $prop->id)->firstOrFail();
        $this->assertSame('en_attente', $commande->statut);
        $this->assertSame($acheteur->id, $commande->acheteur_id);
        $this->assertSame($annonce->id, $commande->annonce_id);
        $this->assertSame('retenue', $prop->fresh()->statut);
        $this->assertSame('non_retenue', $autreProp->fresh()->statut);
        $this->assertSame('pourvu', $besoin->fresh()->statut);
        $this->assertDatabaseHas('historique_commande', [
            'commande_id' => $commande->id, 'nouveau_statut' => 'en_attente',
        ]);
        $this->assertDatabaseHas('notification', ['utilisateur_id' => $producteur->id, 'type' => 'commande_creee']);
    }

    public function test_retenir_deux_fois_409(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $besoin = $this->besoinDe($acheteur);
        $prop = $this->propositionDe($besoin, $producteur, $this->annonceDe($producteur));

        Sanctum::actingAs($acheteur);
        $this->patchJson("/api/propositions/{$prop->id}/retenir")->assertCreated();
        $this->patchJson("/api/propositions/{$prop->id}/retenir")->assertStatus(409);
    }

    public function test_retenir_par_un_autre_acheteur_403(): void
    {
        $producteur = $this->producteur();
        $besoin = $this->besoinDe($this->acheteur());
        $prop = $this->propositionDe($besoin, $producteur, $this->annonceDe($producteur));

        Sanctum::actingAs($this->acheteur('autre@test.tg'));
        $this->patchJson("/api/propositions/{$prop->id}/retenir")->assertForbidden();
        $this->assertDatabaseMissing('commande', ['proposition_id' => $prop->id]);
    }

    public function test_retenir_avec_annonce_epuisee_409_rien_modifie(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $besoin = $this->besoinDe($acheteur);
        $annonce = $this->annonceDe($producteur, 10);
        $prop = $this->propositionDe($besoin, $producteur, $annonce, 50); // 50 > stock 10

        Sanctum::actingAs($acheteur);
        $this->patchJson("/api/propositions/{$prop->id}/retenir")->assertStatus(409);

        $this->assertSame('en_attente', $prop->fresh()->statut);
        $this->assertSame('ouvert', $besoin->fresh()->statut);
        $this->assertDatabaseMissing('commande', ['proposition_id' => $prop->id]);
    }

    public function test_proposition_retiree_par_son_producteur(): void
    {
        $producteur = $this->producteur();
        $besoin = $this->besoinDe($this->acheteur());
        $prop = $this->propositionDe($besoin, $producteur, $this->annonceDe($producteur));

        Sanctum::actingAs($producteur);
        $this->patchJson("/api/propositions/{$prop->id}/retirer")->assertOk();
        $this->assertSame('non_retenue', $prop->fresh()->statut);
    }

    // --- Expiration ---

    public function test_commande_expirer_passe_les_besoins_echus_en_expire(): void
    {
        $acheteur = $this->acheteur();
        $echu = $this->besoinDe($acheteur, ['date_expiration' => now()->subDay()->toDateString()]);
        $futur = $this->besoinDe($acheteur, ['produit' => 'Autre', 'date_expiration' => now()->addDays(3)->toDateString()]);

        $this->artisan('besoins:expirer')->assertSuccessful();

        $this->assertSame('expire', $echu->fresh()->statut);
        $this->assertSame('ouvert', $futur->fresh()->statut);
        $this->assertDatabaseHas('notification', ['utilisateur_id' => $acheteur->id, 'type' => 'besoin_expire']);
    }

    public function test_besoin_echu_traite_comme_expire_a_la_lecture(): void
    {
        $producteur = $this->producteur();
        $echu = $this->besoinDe($this->acheteur(), ['date_expiration' => now()->subDay()->toDateString()]);

        Sanctum::actingAs($producteur);
        $this->getJson('/api/besoins')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/besoins/{$echu->id}")->assertNotFound();
    }

    // --- Admin ---

    public function test_admin_liste_besoins(): void
    {
        $this->besoinDe($this->acheteur());
        $admin = Utilisateur::create([
            'nom' => 'Admin', 'email' => 'admin@test.tg', 'mot_de_passe' => 'x',
            'role' => 'admin', 'ville' => 'Lomé', 'region' => 'Maritime', 'statut' => 'actif',
        ]);

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/besoins?statut=ouvert')->assertOk()->assertJsonCount(1, 'data');
    }
}

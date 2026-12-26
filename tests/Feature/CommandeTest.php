<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests du workflow des commandes et de la gestion du stock (S3).
 * Le verrou lockForUpdate est ignoré par SQLite : la sérialisation réelle
 * des acceptations simultanées est vérifiée manuellement sur MySQL.
 */
class CommandeTest extends TestCase
{
    use RefreshDatabase;

    private function producteur(string $email = 'prod@test.tg'): Utilisateur
    {
        $u = Utilisateur::create([
            'nom' => 'Producteur Test', 'email' => $email,
            'telephone' => '90'.random_int(10000000, 99999999), 'mot_de_passe' => 'MotDePasse2026',
            'role' => 'producteur', 'ville' => 'Kpalimé', 'region' => 'Plateaux',
            'adresse' => 'Quartier Centre', 'statut' => 'actif',
        ]);
        $u->profilProducteur()->create([
            'localite' => 'Kpalimé', 'region' => 'Plateaux',
            'description' => 'Producteur maraîcher.', 'types_produits' => 'Légumes',
        ]);
        return $u;
    }

    private function acheteur(string $email = 'ach@test.tg'): Utilisateur
    {
        return Utilisateur::create([
            'nom' => 'Acheteur Test', 'email' => $email,
            'telephone' => '91'.random_int(10000000, 99999999), 'mot_de_passe' => 'MotDePasse2026',
            'role' => 'acheteur', 'type_acheteur' => 'restaurant',
            'ville' => 'Lomé', 'region' => 'Maritime',
            'adresse' => 'Bè-Kpota', 'statut' => 'actif',
        ]);
    }

    private function admin(): Utilisateur
    {
        return Utilisateur::create([
            'nom' => 'Admin Test', 'email' => 'admin@test.tg',
            'mot_de_passe' => 'MotDePasse2026', 'role' => 'admin',
            'ville' => 'Lomé', 'region' => 'Maritime', 'statut' => 'actif',
        ]);
    }

    private function categorieId(): int
    {
        return Categorie::firstOrCreate(['nom' => 'Légumes'], ['description' => 'test'])->id;
    }

    private function annonceDe(Utilisateur $producteur, float $stock = 100, float $prix = 400, float $min = 5): Annonce
    {
        return Annonce::create([
            'producteur_id' => $producteur->id, 'categorie_id' => $this->categorieId(),
            'titre' => 'Tomate fraîche', 'description' => 'desc',
            'quantite_disponible' => $stock, 'unite' => 'kg',
            'prix_unitaire' => $prix, 'quantite_min' => $min,
            'localite' => 'Kpalimé', 'region' => 'Plateaux',
            'date_disponibilite' => '2026-12-30', 'statut' => 'active',
        ]);
    }

    private function commander(Utilisateur $acheteur, Annonce $annonce, float $quantite): Commande
    {
        Sanctum::actingAs($acheteur);
        $reponse = $this->postJson('/api/commandes', ['annonce_id' => $annonce->id, 'quantite' => $quantite]);
        $reponse->assertCreated();
        return Commande::where('reference', $reponse->json('commande.reference'))->firstOrFail();
    }

    // --- Création ---

    public function test_commande_valide_creee_en_attente_avec_historique(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 100, 400);

        $commande = $this->commander($acheteur, $annonce, 20);

        $this->assertSame('en_attente', $commande->statut);
        $this->assertNotNull($commande->reference);
        $this->assertSame('8000.00', $commande->montant_indicatif);
        $this->assertDatabaseHas('historique_commande', [
            'commande_id' => $commande->id,
            'nouveau_statut' => 'en_attente',
        ]);
        $this->assertDatabaseHas('notification', [
            'utilisateur_id' => $producteur->id,
            'type' => 'commande_creee',
        ]);
    }

    public function test_quantite_superieure_au_stock_refusee(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 10);

        Sanctum::actingAs($acheteur);
        $this->postJson('/api/commandes', ['annonce_id' => $annonce->id, 'quantite' => 50])
            ->assertUnprocessable();
    }

    public function test_quantite_superieure_au_minimum_refusee(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 100, 400, 10);

        Sanctum::actingAs($acheteur);
        $this->postJson('/api/commandes', ['annonce_id' => $annonce->id, 'quantite' => 3])
            ->assertUnprocessable();
    }

    public function test_quantite_zero_refusee(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur);

        Sanctum::actingAs($acheteur);
        $this->postJson('/api/commandes', ['annonce_id' => $annonce->id, 'quantite' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('quantite');
    }

    public function test_producteur_ne_peut_pas_commander(): void
    {
        $producteur = $this->producteur();
        $annonce = $this->annonceDe($producteur);

        Sanctum::actingAs($producteur);
        $this->postJson('/api/commandes', ['annonce_id' => $annonce->id, 'quantite' => 10])
            ->assertForbidden();
    }

    public function test_commande_sans_authentification_401(): void
    {
        $this->postJson('/api/commandes', ['annonce_id' => 1, 'quantite' => 10])->assertUnauthorized();
    }

    // --- Acceptation / stock ---

    public function test_acceptation_deduit_le_stock_et_fige_le_prix(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 100, 400);
        $commande = $this->commander($acheteur, $annonce, 30);

        Sanctum::actingAs($producteur);
        $this->patchJson("/api/commandes/{$commande->id}/accepter")->assertOk();

        $this->assertSame('70.00', $annonce->fresh()->quantite_disponible);
        $this->assertSame('acceptee', $commande->fresh()->statut);
        $this->assertSame('400.00', $commande->fresh()->prix_convenu);
        $this->assertDatabaseHas('historique_commande', [
            'commande_id' => $commande->id, 'ancien_statut' => 'en_attente', 'nouveau_statut' => 'acceptee',
        ]);
        $this->assertDatabaseHas('notification', [
            'utilisateur_id' => $acheteur->id, 'type' => 'commande_acceptee',
        ]);
    }

    public function test_deux_commandes_sur_meme_stock_seule_la_premiere_passe(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 10, 400, 1);
        $c1 = $this->commander($acheteur, $annonce, 8);
        $c2 = $this->commander($acheteur, $annonce, 8);

        Sanctum::actingAs($producteur);
        $this->patchJson("/api/commandes/{$c1->id}/accepter")->assertOk();
        $this->patchJson("/api/commandes/{$c2->id}/accepter")->assertStatus(409);

        $this->assertSame('2.00', $annonce->fresh()->quantite_disponible);
        $this->assertSame('en_attente', $c2->fresh()->statut);
    }

    public function test_stock_a_zero_passe_annonce_epuisee(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 10, 400, 1);
        $commande = $this->commander($acheteur, $annonce, 10);

        Sanctum::actingAs($producteur);
        $this->patchJson("/api/commandes/{$commande->id}/accepter")->assertOk();

        $this->assertSame('epuisee', $annonce->fresh()->statut);
        $this->assertSame('0.00', $annonce->fresh()->quantite_disponible);
    }

    public function test_prix_convenu_inchange_apres_modification_de_l_annonce(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 100, 400);
        $commande = $this->commander($acheteur, $annonce, 10);

        Sanctum::actingAs($producteur);
        $this->patchJson("/api/commandes/{$commande->id}/accepter")->assertOk();
        $this->patchJson("/api/annonces/{$annonce->id}/quantite", ['quantite' => 50])->assertOk();
        $this->putJson("/api/annonces/{$annonce->id}", ['prix' => 999])->assertOk();

        $this->assertSame('400.00', $commande->fresh()->prix_convenu);
    }

    public function test_accepter_annonce_d_un_autre_producteur_403(): void
    {
        $producteur = $this->producteur();
        $autre = $this->producteur('prod2@test.tg');
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($autre);
        $commande = $this->commander($acheteur, $annonce, 10);

        Sanctum::actingAs($producteur);
        $this->patchJson("/api/commandes/{$commande->id}/accepter")->assertForbidden();
        $this->assertSame('en_attente', $commande->fresh()->statut);
    }

    // --- Refus / annulation ---

    public function test_refus_sans_motif_422_avec_motif_ok(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur);
        $commande = $this->commander($acheteur, $annonce, 10);

        Sanctum::actingAs($producteur);
        $this->patchJson("/api/commandes/{$commande->id}/refuser", [])
            ->assertUnprocessable()->assertJsonValidationErrors('motif');

        $this->patchJson("/api/commandes/{$commande->id}/refuser", ['motif' => 'Récolte déjà vendue'])
            ->assertOk();

        $this->assertSame('refusee', $commande->fresh()->statut);
        $this->assertDatabaseHas('historique_commande', [
            'commande_id' => $commande->id, 'nouveau_statut' => 'refusee',
        ]);
    }

    public function test_annulation_sans_motif_422(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur);
        $commande = $this->commander($acheteur, $annonce, 10);

        Sanctum::actingAs($acheteur);
        $this->patchJson("/api/commandes/{$commande->id}/annuler", [])
            ->assertUnprocessable()->assertJsonValidationErrors('motif');
    }

    public function test_annulation_apres_acceptation_restitue_le_stock(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 10, 400, 1);
        $commande = $this->commander($acheteur, $annonce, 10); // stock → 0, épuisée

        Sanctum::actingAs($producteur);
        $this->patchJson("/api/commandes/{$commande->id}/accepter")->assertOk();
        $this->assertSame('epuisee', $annonce->fresh()->statut);

        Sanctum::actingAs($acheteur);
        $this->patchJson("/api/commandes/{$commande->id}/annuler", ['motif' => 'Changement de besoin'])
            ->assertOk();

        $this->assertSame('10.00', $annonce->fresh()->quantite_disponible);
        $this->assertSame('active', $annonce->fresh()->statut);
        $this->assertSame('annulee', $commande->fresh()->statut);
        $this->assertDatabaseHas('notification', [
            'utilisateur_id' => $producteur->id, 'type' => 'commande_annulee',
        ]);
    }

    public function test_annulation_par_un_tiers_403(): void
    {
        $producteur = $this->producteur();
        $autre = $this->producteur('prod2@test.tg');
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur);
        $commande = $this->commander($acheteur, $annonce, 10);

        Sanctum::actingAs($autre);
        $this->patchJson("/api/commandes/{$commande->id}/annuler", ['motif' => 'Non'])
            ->assertForbidden();
    }

    // --- Transitions interdites (RG08) ---

    public function test_transitions_interdites_409(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 100);
        $commande = $this->commander($acheteur, $annonce, 10);

        // Accepter deux fois : la 2e est refusée.
        Sanctum::actingAs($producteur);
        $this->patchJson("/api/commandes/{$commande->id}/accepter")->assertOk();
        $this->patchJson("/api/commandes/{$commande->id}/accepter")->assertStatus(409);

        // Annuler une commande terminée : refusé.
        Sanctum::actingAs($acheteur);
        $this->patchJson("/api/commandes/{$commande->id}/confirmer-reception")->assertOk();
        $this->patchJson("/api/commandes/{$commande->id}/annuler", ['motif' => 'Trop tard'])
            ->assertStatus(409);
    }

    public function test_terminer_une_commande_non_acceptee_409(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur);
        $commande = $this->commander($acheteur, $annonce, 10);

        Sanctum::actingAs($acheteur);
        $this->patchJson("/api/commandes/{$commande->id}/confirmer-reception")->assertStatus(409);
    }

    public function test_confirmer_reception_par_un_autre_acheteur_403(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $autreAcheteur = $this->acheteur('ach2@test.tg');
        $annonce = $this->annonceDe($producteur, 100);
        $commande = $this->commander($acheteur, $annonce, 10);

        Sanctum::actingAs($producteur);
        $this->patchJson("/api/commandes/{$commande->id}/accepter")->assertOk();

        Sanctum::actingAs($autreAcheteur);
        $this->patchJson("/api/commandes/{$commande->id}/confirmer-reception")->assertForbidden();
    }

    // --- Visibilité et coordonnées (RG06 / EF-28) ---

    public function test_detail_cache_aux_parties_et_admin_seulement(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $tiers = $this->acheteur('tiers@test.tg');
        $annonce = $this->annonceDe($producteur);
        $commande = $this->commander($acheteur, $annonce, 10);

        Sanctum::actingAs($tiers);
        $this->getJson("/api/commandes/{$commande->id}")->assertForbidden();

        Sanctum::actingAs($this->admin());
        $this->getJson("/api/commandes/{$commande->id}")->assertOk();
    }

    public function test_coordonnees_absentes_avant_acceptation_presents_apres(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur);
        $commande = $this->commander($acheteur, $annonce, 10);

        // Avant acceptation : le producteur ne voit pas le téléphone de l'acheteur.
        Sanctum::actingAs($producteur);
        $this->getJson("/api/commandes/{$commande->id}")
            ->assertOk()
            ->assertJsonPath('commande.coordonnees_visibles', false)
            ->assertJsonMissingPath('commande.acheteur.telephone')
            ->assertJsonMissingPath('commande.acheteur.email');

        // Après acceptation : coordonnées visibles.
        $this->patchJson("/api/commandes/{$commande->id}/accepter")->assertOk();
        $reponse = $this->getJson("/api/commandes/{$commande->id}")->assertOk()
            ->assertJsonPath('commande.coordonnees_visibles', true);
        $this->assertArrayHasKey('telephone', $reponse->json('commande.acheteur'));
        $this->assertArrayHasKey('telephone', $reponse->json('commande.producteur'));
    }

    public function test_listes_filtrees_par_statut(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 100);
        $this->commander($acheteur, $annonce, 10);

        Sanctum::actingAs($acheteur);
        $this->getJson('/api/acheteur/commandes?statut=en_attente')->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/acheteur/commandes?statut=terminee')->assertOk()
            ->assertJsonCount(0, 'data');

        // Le producteur ne voit que les commandes de SES annonces.
        Sanctum::actingAs($producteur);
        $this->getJson('/api/producteur/commandes')->assertOk()->assertJsonCount(1, 'data');

        $autre = $this->producteur('prod2@test.tg');
        Sanctum::actingAs($autre);
        $this->getJson('/api/producteur/commandes')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_admin_liste_commandes_lecture_seule(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur);
        $this->commander($acheteur, $annonce, 10);

        Sanctum::actingAs($this->admin());
        $this->getJson('/api/admin/commandes?statut=en_attente')->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson("/api/commandes/1/accepter")->assertForbidden(); // admin ne peut pas accepter
    }
}

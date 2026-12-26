<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests de la gestion des annonces par le producteur propriétaire (S2).
 */
class AnnonceTest extends TestCase
{
    use RefreshDatabase;

    private function producteur(): Utilisateur
    {
        $u = Utilisateur::create([
            'nom' => 'Producteur Test', 'email' => 'prod@test.tg',
            'mot_de_passe' => 'MotDePasse2026', 'role' => 'producteur',
            'ville' => 'Kpalimé', 'region' => 'Plateaux', 'statut' => 'actif',
        ]);
        $u->profilProducteur()->create(['localite' => 'Kpalimé', 'region' => 'Plateaux']);
        return $u;
    }

    private function autreProducteur(): Utilisateur
    {
        $u = Utilisateur::create([
            'nom' => 'Autre Producteur', 'email' => 'prod2@test.tg',
            'mot_de_passe' => 'MotDePasse2026', 'role' => 'producteur',
            'ville' => 'Dapaong', 'region' => 'Savanes', 'statut' => 'actif',
        ]);
        $u->profilProducteur()->create(['localite' => 'Dapaong', 'region' => 'Savanes']);
        return $u;
    }

    private function acheteur(): Utilisateur
    {
        return Utilisateur::create([
            'nom' => 'Acheteur Test', 'email' => 'ach@test.tg',
            'mot_de_passe' => 'MotDePasse2026', 'role' => 'acheteur',
            'type_acheteur' => 'particulier', 'ville' => 'Lomé',
            'region' => 'Maritime', 'statut' => 'actif',
        ]);
    }

    private function categorieId(): int
    {
        return Categorie::firstOrCreate(['nom' => 'Légumes'], ['description' => 'test'])->id;
    }

    private function payload(array $surcharge = []): array
    {
        return array_merge([
            'titre' => 'Tomate fraîche',
            'description' => 'Tomates de saison, récolte du matin.',
            'categorie_id' => $this->categorieId(),
            'quantite' => 100,
            'unite' => 'kg',
            'prix' => 500,
            'quantite_minimale' => 10,
            'localite' => 'Kpalimé',
            'region' => 'Plateaux',
            'date_disponibilite' => '2026-12-30',
        ], $surcharge);
    }

    public function test_creation_annonce_valide(): void
    {
        $producteur = $this->producteur();
        Sanctum::actingAs($producteur);

        $this->postJson('/api/annonces', $this->payload())
            ->assertCreated()
            ->assertJsonPath('annonce.titre', 'Tomate fraîche')
            ->assertJsonPath('annonce.quantite_disponible', '100.00');

        $this->assertDatabaseHas('annonce', [
            'titre' => 'Tomate fraîche',
            'producteur_id' => $producteur->id,
            'statut' => 'active',
        ]);
    }

    public function test_creation_sans_authentification_401(): void
    {
        $this->postJson('/api/annonces', $this->payload())->assertUnauthorized();
    }

    public function test_creation_refusee_au_role_acheteur(): void
    {
        Sanctum::actingAs($this->acheteur());
        $this->postJson('/api/annonces', $this->payload())->assertForbidden();
    }

    public function test_creation_quantite_zero_refusee(): void
    {
        Sanctum::actingAs($this->producteur());
        $this->postJson('/api/annonces', $this->payload(['quantite' => 0]))
            ->assertUnprocessable()->assertJsonValidationErrors('quantite');
    }

    public function test_creation_prix_zero_refuse(): void
    {
        Sanctum::actingAs($this->producteur());
        $this->postJson('/api/annonces', $this->payload(['prix' => 0]))
            ->assertUnprocessable()->assertJsonValidationErrors('prix');
    }

    public function test_creation_unite_invalide_refusee(): void
    {
        Sanctum::actingAs($this->producteur());
        $this->postJson('/api/annonces', $this->payload(['unite' => 'palette']))
            ->assertUnprocessable()->assertJsonValidationErrors('unite');
    }

    public function test_creation_categorie_inexistante_refusee(): void
    {
        Sanctum::actingAs($this->producteur());
        $this->postJson('/api/annonces', $this->payload(['categorie_id' => 999]))
            ->assertUnprocessable()->assertJsonValidationErrors('categorie_id');
    }

    public function test_mise_a_jour_par_le_proprietaire(): void
    {
        $producteur = $this->producteur();
        Sanctum::actingAs($producteur);
        $annonce = Annonce::create([
            'producteur_id' => $producteur->id, 'categorie_id' => $this->categorieId(),
            'titre' => 'Ancien', 'description' => 'desc', 'quantite_disponible' => 50,
            'unite' => 'kg', 'prix_unitaire' => 400, 'quantite_min' => 5,
            'localite' => 'Kpalimé', 'region' => 'Plateaux',
            'date_disponibilite' => '2026-12-30', 'statut' => 'active',
        ]);

        $this->putJson("/api/annonces/{$annonce->id}", ['titre' => 'Nouveau titre', 'prix' => 600])
            ->assertOk()->assertJsonPath('annonce.titre', 'Nouveau titre');

        $this->assertSame('600.00', $annonce->fresh()->prix_unitaire);
    }

    public function test_mise_a_jour_annonce_d_un_autre_producteur_403(): void
    {
        $producteur = $this->producteur();
        $autre = $this->autreProducteur();
        Sanctum::actingAs($producteur);

        $annonce = Annonce::create([
            'producteur_id' => $autre->id, 'categorie_id' => $this->categorieId(),
            'titre' => 'Pas à toi', 'description' => 'desc', 'quantite_disponible' => 50,
            'unite' => 'kg', 'prix_unitaire' => 400, 'quantite_min' => 5,
            'localite' => 'Dapaong', 'region' => 'Savanes',
            'date_disponibilite' => '2026-12-30', 'statut' => 'active',
        ]);

        $this->putJson("/api/annonces/{$annonce->id}", ['titre' => 'Hack'])
            ->assertForbidden();
        $this->assertSame('Pas à toi', $annonce->fresh()->titre);
    }

    public function test_patch_quantite_negative_refusee(): void
    {
        $producteur = $this->producteur();
        Sanctum::actingAs($producteur);
        $annonce = $this->annonceDe($producteur, 100);

        $this->patchJson("/api/annonces/{$annonce->id}/quantite", ['quantite' => -5])
            ->assertUnprocessable();
    }

    public function test_patch_quantite_zero_passe_epuisee_puis_reactive(): void
    {
        $producteur = $this->producteur();
        Sanctum::actingAs($producteur);
        $annonce = $this->annonceDe($producteur, 100);

        $this->patchJson("/api/annonces/{$annonce->id}/quantite", ['quantite' => 0])
            ->assertOk()->assertJsonPath('annonce.statut', 'epuisee');

        $this->patchJson("/api/annonces/{$annonce->id}/quantite", ['quantite' => 30])
            ->assertOk()->assertJsonPath('annonce.statut', 'active');
    }

    public function test_delete_marque_retiree_sans_effacer(): void
    {
        $producteur = $this->producteur();
        Sanctum::actingAs($producteur);
        $annonce = $this->annonceDe($producteur, 100);

        $this->deleteJson("/api/annonces/{$annonce->id}")->assertOk();

        $this->assertSame('retiree', $annonce->fresh()->statut);
        $this->assertDatabaseHas('annonce', ['id' => $annonce->id]);
    }

    public function test_delete_annonce_d_un_autre_403(): void
    {
        $producteur = $this->producteur();
        $autre = $this->autreProducteur();
        Sanctum::actingAs($producteur);
        $annonce = $this->annonceDe($autre, 50);

        $this->deleteJson("/api/annonces/{$annonce->id}")->assertForbidden();
    }

    public function test_photo_proprietaire_ok_nom_genere(): void
    {
        Storage::fake('public');
        $producteur = $this->producteur();
        Sanctum::actingAs($producteur);
        $annonce = $this->annonceDe($producteur, 100);

        $reponse = $this->postJson("/api/annonces/{$annonce->id}/photo", [
            'photo' => UploadedFile::fake()->image('mon-super-nom.jpg', 800, 600),
        ])->assertOk();

        $photo = $reponse->json('annonce.photo');
        $this->assertNotNull($photo);
        $this->assertStringNotContainsString('mon-super-nom', $photo);
        Storage::disk('public')->assertExists($photo);
    }

    public function test_photo_refusee_sinon_proprietaire(): void
    {
        Storage::fake('public');
        $producteur = $this->producteur();
        $autre = $this->autreProducteur();
        Sanctum::actingAs($producteur);
        $annonce = $this->annonceDe($autre, 50);

        $this->postJson("/api/annonces/{$annonce->id}/photo", [
            'photo' => UploadedFile::fake()->image('x.jpg'),
        ])->assertForbidden();
    }

    public function test_mes_annonces_paginees(): void
    {
        $producteur = $this->producteur();
        Sanctum::actingAs($producteur);
        $this->annonceDe($producteur, 10);
        $this->annonceDe($producteur, 20);

        $this->getJson('/api/mes-annonces')
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page']);
    }

    private function annonceDe(Utilisateur $producteur, float $quantite): Annonce
    {
        return Annonce::create([
            'producteur_id' => $producteur->id, 'categorie_id' => $this->categorieId(),
            'titre' => 'Annonce '.uniqid(), 'description' => 'desc',
            'quantite_disponible' => $quantite, 'unite' => 'kg',
            'prix_unitaire' => 400, 'quantite_min' => 5,
            'localite' => 'Kpalimé', 'region' => 'Plateaux',
            'date_disponibilite' => '2026-12-30', 'statut' => 'active',
        ]);
    }
}

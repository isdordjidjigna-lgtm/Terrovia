<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\JournalAction;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests de la modération des annonces par l'administrateur (S2).
 */
class AdminAnnonceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Utilisateur
    {
        return Utilisateur::create([
            'nom' => 'Admin', 'email' => 'admin@test.tg',
            'mot_de_passe' => 'x', 'role' => 'admin',
            'ville' => 'Lomé', 'region' => 'Maritime', 'statut' => 'actif',
        ]);
    }

    private function annonce(array $surcharge = []): Annonce
    {
        $producteur = Utilisateur::firstOrCreate(
            ['email' => 'p@test.tg'],
            [
                'nom' => 'Prod', 'mot_de_passe' => 'x', 'role' => 'producteur',
                'ville' => 'Kpalimé', 'region' => 'Plateaux', 'statut' => 'actif',
            ]
        );
        $categorie = Categorie::firstOrCreate(['nom' => 'Légumes']);

        return Annonce::create(array_merge([
            'producteur_id' => $producteur->id,
            'categorie_id' => $categorie->id,
            'titre' => 'Annonce test',
            'description' => 'desc',
            'quantite_disponible' => 50,
            'unite' => 'kg',
            'prix_unitaire' => 400,
            'quantite_min' => 5,
            'localite' => 'Kpalimé',
            'region' => 'Plateaux',
            'date_disponibilite' => '2026-12-30',
            'statut' => 'active',
        ], $surcharge));
    }

    public function test_admin_liste_toutes_les_annonces(): void
    {
        $this->annonce();
        $this->annonce(['titre' => 'Masquée', 'statut' => 'masquee']);
        Sanctum::actingAs($this->admin());

        $reponse = $this->getJson('/api/admin/annonces')->assertOk();
        $this->assertSame(2, $reponse->json('total'));
    }

    public function test_masquer_sans_motif_422(): void
    {
        $annonce = $this->annonce();
        Sanctum::actingAs($this->admin());

        $this->patchJson("/api/admin/annonces/{$annonce->id}/masquer", [])
            ->assertUnprocessable()->assertJsonValidationErrors('motif');
    }

    public function test_masquer_avec_motif_journalise(): void
    {
        $admin = $this->admin();
        $annonce = $this->annonce();
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/annonces/{$annonce->id}/masquer", [
            'motif' => 'Prix trompeur signalé',
        ])->assertOk()->assertJsonPath('annonce.statut', 'masquee');

        $this->assertDatabaseHas('journal_action', [
            'admin_id' => $admin->id,
            'action' => 'masquer_annonce',
            'cible_type' => 'annonce',
            'cible_id' => $annonce->id,
            'motif' => 'Prix trompeur signalé',
        ]);

        // L'annonce masquée disparaît du catalogue public.
        $this->getJson('/api/annonces')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_afficher_une_annonce_masquee(): void
    {
        $admin = $this->admin();
        $annonce = $this->annonce(['statut' => 'masquee']);
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/annonces/{$annonce->id}/afficher", [
            'motif' => 'Signalement infondé',
        ])->assertOk()->assertJsonPath('annonce.statut', 'active');

        $this->assertDatabaseHas('journal_action', [
            'action' => 'afficher_annonce',
            'cible_id' => $annonce->id,
        ]);
    }

    public function test_afficher_une_annonce_non_masquee_422(): void
    {
        $annonce = $this->annonce();
        Sanctum::actingAs($this->admin());

        $this->patchJson("/api/admin/annonces/{$annonce->id}/afficher", [
            'motif' => 'Test',
        ])->assertUnprocessable();
    }

    public function test_delete_admin_retire_et_journalise(): void
    {
        $admin = $this->admin();
        $annonce = $this->annonce();
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/admin/annonces/{$annonce->id}", ['motif' => 'Contenu illicite'])
            ->assertOk();

        $this->assertSame('retiree', $annonce->fresh()->statut);
        $this->assertDatabaseHas('journal_action', [
            'action' => 'supprimer_annonce',
            'cible_id' => $annonce->id,
        ]);
    }

    public function test_acheteur_refuse_sur_routes_admin_annonces(): void
    {
        $acheteur = Utilisateur::create([
            'nom' => 'A', 'email' => 'a@test.tg', 'mot_de_passe' => 'x',
            'role' => 'acheteur', 'type_acheteur' => 'particulier',
            'ville' => 'Lomé', 'region' => 'Maritime', 'statut' => 'actif',
        ]);
        Sanctum::actingAs($acheteur);
        $this->getJson('/api/admin/annonces')->assertForbidden();
    }

    public function test_les_reponses_admin_sont_en_json(): void
    {
        Sanctum::actingAs($this->admin());
        $this->patchJson('/api/admin/annonces/99999/masquer', ['motif' => 'x'])
            ->assertNotFound();
    }
}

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
 * Tests des pages d'administration du front (F3).
 */
class FrontAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function utilisateur(array $attrs = []): Utilisateur
    {
        return Utilisateur::create(array_merge([
            'nom' => 'Test User',
            'telephone' => '9200000'.fake()->unique()->numberBetween(10, 99),
            'mot_de_passe' => 'MotDePasse2026!',
            'role' => 'acheteur',
            'type_acheteur' => 'particulier',
            'ville' => 'Lomé',
            'region' => 'Maritime',
            'statut' => 'actif',
        ], $attrs));
    }

    private function admin(): Utilisateur
    {
        return $this->utilisateur(['role' => 'admin', 'type_acheteur' => null]);
    }

    private function annonce(): Annonce
    {
        $producteur = $this->utilisateur(['role' => 'producteur', 'type_acheteur' => null]);
        $categorie = Categorie::firstOrCreate(['nom' => 'Légumes'], ['description' => 'Légumes']);

        return Annonce::create([
            'producteur_id' => $producteur->id,
            'categorie_id' => $categorie->id,
            'titre' => 'Tomates',
            'description' => 'Tomates fraîches',
            'quantite_disponible' => 50,
            'quantite_min' => 5,
            'unite' => 'kg',
            'prix_unitaire' => 1500,
            'localite' => 'Lomé',
            'region' => 'Maritime',
            'date_disponibilite' => now()->addDay()->toDateString(),
            'statut' => 'active',
        ]);
    }

    private function urlsAdmin(Annonce $annonce): array
    {
        $commande = Commande::create([
            'reference' => 'CMD-'.uniqid(),
            'acheteur_id' => $this->utilisateur()->id,
            'annonce_id' => $annonce->id,
            'quantite' => 10,
            'prix_convenu' => 1500,
            'montant_indicatif' => 15000,
            'statut' => 'en_attente',
        ]);

        return [
            '/admin',
            '/admin/utilisateurs',
            '/admin/annonces',
            '/admin/annonces/'.$annonce->id,
            '/admin/moderation',
            '/admin/commandes',
            '/admin/commandes/'.$commande->id,
            '/admin/journal',
            '/admin/stocks',
        ];
    }

    public function test_pages_admin_200_pour_admin(): void
    {
        $this->actingAs($this->admin());
        foreach ($this->urlsAdmin($this->annonce()) as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_pages_admin_403_pour_acheteur_et_producteur(): void
    {
        $urls = $this->urlsAdmin($this->annonce());

        $this->actingAs($this->utilisateur(['role' => 'acheteur']));
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->actingAs($this->utilisateur(['role' => 'producteur', 'type_acheteur' => null]));
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_pages_admin_redirigent_visiteur(): void
    {
        foreach ($this->urlsAdmin($this->annonce()) as $url) {
            $this->get($url)->assertRedirect('/connexion');
        }
    }

    public function test_403_page_personnalisee(): void
    {
        $this->actingAs($this->utilisateur(['role' => 'acheteur']));
        $this->get('/admin')->assertForbidden()->assertSee('Accès refusé');
    }

    public function test_admin_ne_peut_pas_se_suspendre_lui_meme(): void
    {
        $admin = $this->admin();
        Sanctum::actingAs($admin);
        $this->patchJson("/api/admin/utilisateurs/{$admin->id}/suspendre", ['motif' => 'test'])
            ->assertForbidden();
    }

    public function test_actions_admin_exigent_motif(): void
    {
        $admin = $this->admin();
        $cible = $this->utilisateur(['role' => 'producteur', 'type_acheteur' => null]);
        $annonce = $this->annonce();
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/utilisateurs/{$cible->id}/suspendre", [])->assertUnprocessable();
        $this->patchJson("/api/admin/utilisateurs/{$cible->id}/reactiver", [])->assertUnprocessable();
        $this->patchJson("/api/admin/annonces/{$annonce->id}/masquer", [])->assertUnprocessable();
        $this->patchJson("/api/admin/annonces/{$annonce->id}/afficher", [])->assertUnprocessable();
        $this->deleteJson("/api/admin/annonces/{$annonce->id}", [])->assertUnprocessable();
    }

    public function test_suspendre_reecrit_statut_et_journalise(): void
    {
        $admin = $this->admin();
        $cible = $this->utilisateur();
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/utilisateurs/{$cible->id}/suspendre", ['motif' => 'Comportement abusif'])
            ->assertOk();

        $this->assertSame('suspendu', $cible->fresh()->statut);
        $this->assertDatabaseHas('journal_action', [
            'admin_id' => $admin->id,
            'action' => 'suspendre_utilisateur',
            'cible_id' => $cible->id,
            'motif' => 'Comportement abusif',
        ]);
    }

    public function test_endpoints_lecture_admin_existent(): void
    {
        $annonce = $this->annonce();
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/admin/annonces/'.$annonce->id)->assertOk()->assertJsonPath('annonce.id', $annonce->id);
        $this->getJson('/api/admin/avis')->assertOk();
        $this->getJson('/api/admin/indicateurs')->assertOk()->assertJsonStructure(['comptes', 'annonces_actives', 'commandes_par_statut', 'signalements_en_attente']);
        $this->getJson('/api/admin/journal')->assertOk();
    }

    public function test_espace_redirige_admin_vers_admin(): void
    {
        $this->actingAs($this->admin());
        $this->get('/espace')->assertRedirect(route('admin.tableau-de-bord'));
    }

    public function test_contenu_echappe_sur_page_admin(): void
    {
        $annonce = $this->annonce();
        $annonce->update(['titre' => '<script>alert(1)</script>']);
        $this->actingAs($this->admin());

        // La page détail admin ne rend que l'id ; le titre passe par x-text côté client.
        $contenu = $this->get('/admin/annonces/'.$annonce->id)->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $contenu);
    }
}

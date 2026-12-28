<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Tests des pages Blade du front (F1).
 */
class FrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Les tests n'ont pas besoin des assets Vite compilés.
        $this->withoutVite();
    }

    private function utilisateur(array $attrs = []): Utilisateur
    {
        return Utilisateur::create(array_merge([
            'nom' => 'Test User',
            'telephone' => '9000000'.fake()->unique()->numberBetween(10, 99),
            'mot_de_passe' => 'MotDePasse2026!',
            'role' => 'acheteur',
            'type_acheteur' => 'particulier',
            'ville' => 'Lomé',
            'region' => 'Maritime',
            'statut' => 'actif',
        ], $attrs));
    }

    private function annonce(array $attrs = []): Annonce
    {
        $producteur = $this->utilisateur(['role' => 'producteur', 'type_acheteur' => null]);
        $categorie = Categorie::firstOrCreate(['nom' => 'Légumes'], ['description' => 'Légumes']);

        return Annonce::create(array_merge([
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
        ], $attrs));
    }

    public function test_les_pages_publiques_repondent_200(): void
    {
        $this->annonce();

        foreach (['/', '/catalogue', '/connexion', '/inscription'] as $url) {
            $this->get($url)->assertOk()->assertSee('Terrovia');
        }
    }

    public function test_page_annonce_et_profil_producteur_200(): void
    {
        $annonce = $this->annonce(['titre' => 'Maïs bio']);

        $this->get('/annonces/'.$annonce->id)->assertOk()->assertSee('Maïs bio');
        $this->get('/producteurs/'.$annonce->producteur_id)->assertOk();
    }

    public function test_profil_protege_redirige(): void
    {
        $this->get('/profil')->assertRedirect('/connexion');
    }

    public function test_profil_accessible_apres_connexion(): void
    {
        $u = $this->utilisateur();
        $this->post('/connexion', ['identifiant' => $u->telephone, 'mot_de_passe' => 'MotDePasse2026!']);
        $this->get('/profil')->assertOk();
    }

    public function test_contenu_utilisateur_echappe_contre_xss(): void
    {
        $annonce = $this->annonce(['titre' => '<script>alert(1)</script>']);
        $reponse = $this->get('/annonces/'.$annonce->id);
        $reponse->assertOk();
        // Le titre doit être échappé, jamais injecté tel quel.
        $this->assertStringNotContainsString('<script>alert(1)</script>', $reponse->getContent());
        $this->assertStringContainsString('&lt;script&gt;', $reponse->getContent());
    }

    public function test_acheteur_ne_voit_pas_navigation_producteur(): void
    {
        $u = $this->utilisateur(['role' => 'acheteur']);
        $this->actingAs($u, 'web');
        $reponse = $this->get('/catalogue')->assertOk();
        $this->assertStringNotContainsString('Mes annonces', $reponse->getContent());
    }

    public function test_producteur_voit_navigation_produit(): void
    {
        $u = $this->utilisateur(['role' => 'producteur', 'type_acheteur' => null]);
        $this->actingAs($u, 'web');
        $this->get('/catalogue')->assertSee('Mes annonces');
    }

    public function test_deconnexion_invalide_la_session(): void
    {
        $u = $this->utilisateur();
        $this->actingAs($u, 'web');
        $this->post('/deconnexion');
        $this->assertGuest('web');
        $this->get('/profil')->assertRedirect();
    }

    public function test_conexion_echouee_message_generique(): void
    {
        $u = $this->utilisateur();
        $reponse = $this->post('/connexion', [
            'identifiant' => $u->telephone,
            'mot_de_passe' => 'mauvais-mot-de-passe',
        ]);
        $reponse->assertSessionHasErrors('identifiant');
        $erreurs = session('errors')->get('identifiant');
        $this->assertStringContainsString('Identifiants incorrects', $erreurs[0]);
        // Ne précise jamais quel champ est en cause.
        $this->assertStringNotContainsString('mot de passe', mb_strtolower($erreurs[0]));
    }

    public function test_compte_suspendu_ne_peut_pas_se_connecter(): void
    {
        $u = $this->utilisateur(['statut' => 'suspendu']);
        $this->post('/connexion', ['identifiant' => $u->telephone, 'mot_de_passe' => 'MotDePasse2026!'])
            ->assertSessionHasErrors();
        $this->assertGuest('web');
    }

    public function test_inscription_cree_compte_et_connecte(): void
    {
        $this->post('/inscription', [
            'nom' => 'Nouveau Producteur',
            'telephone' => '97000001',
            'mot_de_passe' => 'SuperMotDePasse1',
            'mot_de_passe_confirmation' => 'SuperMotDePasse1',
            'role' => 'producteur',
            'ville' => 'Kara',
            'region' => 'Kara',
        ])->assertRedirect(route('profil'));

        $this->assertAuthenticated('web');
        $this->assertDatabaseHas('utilisateur', ['nom' => 'Nouveau Producteur', 'role' => 'producteur', 'statut' => 'actif']);
    }

    public function test_erreur_404_page_personnalisee(): void
    {
        $this->get('/page-inexistante')->assertNotFound()->assertSee('Page introuvable');
    }

    public function test_mot_de_passe_jamais_affiche(): void
    {
        $u = $this->utilisateur();
        $this->actingAs($u, 'web');
        $this->get('/profil')->assertDontSee('MotDePasse2026!', false);
    }
}

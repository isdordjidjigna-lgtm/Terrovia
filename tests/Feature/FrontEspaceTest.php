<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Besoin;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests des espaces acheteur/producteur du front (F2).
 */
class FrontEspaceTest extends TestCase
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
            'telephone' => '9100000'.fake()->unique()->numberBetween(10, 99),
            'mot_de_passe' => 'MotDePasse2026!',
            'role' => 'acheteur',
            'type_acheteur' => 'particulier',
            'ville' => 'Lomé',
            'region' => 'Maritime',
            'statut' => 'actif',
        ], $attrs));
    }

    private function producteur(): Utilisateur
    {
        return $this->utilisateur(['role' => 'producteur', 'type_acheteur' => null]);
    }

    private function annonce(?Utilisateur $producteur = null): Annonce
    {
        $producteur ??= $this->producteur();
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

    private function besoin(?Utilisateur $acheteur = null): Besoin
    {
        $acheteur ??= $this->utilisateur();
        $categorie = Categorie::firstOrCreate(['nom' => 'Légumes'], ['description' => 'Légumes']);

        return Besoin::create([
            'acheteur_id' => $acheteur->id,
            'categorie_id' => $categorie->id,
            'produit' => 'Maïs',
            'quantite' => 100,
            'unite' => 'kg',
            'lieu_livraison' => 'Lomé',
            'date_souhaitee' => now()->addDays(10)->toDateString(),
            'date_expiration' => now()->addDays(5)->toDateString(),
            'statut' => 'ouvert',
        ]);
    }

    private function commande(?Utilisateur $acheteur = null, ?Annonce $annonce = null, string $statut = 'en_attente'): Commande
    {
        $acheteur ??= $this->utilisateur();
        $annonce ??= $this->annonce();

        return Commande::create([
            'reference' => 'CMD-'.uniqid(),
            'acheteur_id' => $acheteur->id,
            'annonce_id' => $annonce->id,
            'quantite' => 10,
            'prix_convenu' => 1500,
            'montant_indicatif' => 15000,
            'statut' => $statut,
        ]);
    }

    // ---------- Visiteur ----------

    public function test_pages_protegees_redirigent_vers_connexion(): void
    {
        $annonce = $this->annonce();
        $besoin = $this->besoin();
        $commande = $this->commande();

        foreach ([
            '/espace', '/espace/acheteur', '/espace/producteur',
            '/mes-commandes', '/commande/nouvelle/'.$annonce->id, '/commandes/'.$commande->id,
            '/mes-besoins', '/besoins/'.$besoin->id.'/propositions',
            '/mes-annonces', '/mes-annonces/nouvelle', '/demandes',
            '/besoins-achat', '/besoins-achat/'.$besoin->id, '/mes-propositions',
            '/notifications',
        ] as $url) {
            $this->get($url)->assertRedirect('/connexion');
        }
    }

    // ---------- Rôle croisé : 403 ----------

    public function test_acheteur_ne_peut_pas_acceder_espace_producteur(): void
    {
        $this->actingAs($this->utilisateur(['role' => 'acheteur']));
        foreach (['/espace/producteur', '/mes-annonces', '/mes-annonces/nouvelle', '/demandes', '/besoins-achat', '/mes-propositions'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_producteur_ne_peut_pas_acceder_espace_acheteur(): void
    {
        $annonce = $this->annonce(); // id réel : le binding passe, le middleware rôle bloque
        $this->actingAs($this->producteur());
        foreach (['/espace/acheteur', '/mes-commandes', '/mes-besoins', '/commande/nouvelle/'.$annonce->id] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_403_page_personnalisee(): void
    {
        $this->actingAs($this->utilisateur(['role' => 'acheteur']));
        $this->get('/mes-annonces')->assertForbidden()->assertSee('Accès refusé');
    }

    // ---------- 200 pour le bon rôle ----------

    public function test_espace_acheteur_pages_200(): void
    {
        $acheteur = $this->utilisateur(['role' => 'acheteur']);
        $this->actingAs($acheteur);
        $annonce = $this->annonce();
        $besoin = $this->besoin($acheteur);
        $commande = $this->commande($acheteur);

        foreach (['/espace/acheteur', '/mes-commandes', '/commandes/'.$commande->id, '/commande/nouvelle/'.$annonce->id, '/mes-besoins', '/besoins/'.$besoin->id.'/propositions'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_espace_producteur_pages_200(): void
    {
        $this->actingAs($this->producteur());
        $besoin = $this->besoin();

        foreach (['/espace/producteur', '/mes-annonces', '/mes-annonces/nouvelle', '/demandes', '/besoins-achat', '/besoins-achat/'.$besoin->id, '/mes-propositions'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_announcement_formulaire_modifier_200(): void
    {
        $this->actingAs($this->producteur());
        $annonce = $this->annonce();
        $this->get('/mes-annonces/'.$annonce->id.'/modifier')->assertOk();
    }

    public function test_notifications_page_200_pour_les_deux_roles(): void
    {
        $this->actingAs($this->utilisateur());
        $this->get('/notifications')->assertOk();
        $this->actingAs($this->producteur());
        $this->get('/notifications')->assertOk();
    }

    public function test_redirection_espace_selon_role(): void
    {
        $this->actingAs($this->utilisateur(['role' => 'acheteur']));
        $this->get('/espace')->assertRedirect(route('espace.acheteur'));
        $this->actingAs($this->producteur());
        $this->get('/espace')->assertRedirect(route('espace.producteur'));
    }

    // ---------- Sécurité ----------

    public function test_besoin_propositions_page_403_pour_autre_acheteur(): void
    {
        $besoin = $this->besoin(); // appartient à un autre acheteur
        $this->actingAs($this->utilisateur());
        $this->get('/besoins/'.$besoin->id.'/propositions')->assertForbidden();
    }

    public function test_commande_page_ne_contient_pas_coordonnees_serveur(): void
    {
        $producteur = $this->producteur();
        $producteur->update(['telephone' => '22880001122', 'ville' => 'Kara']);
        $commande = $this->commande(null, $this->annonce($producteur));

        $this->actingAs($commande->acheteur);
        $contenu = $this->get('/commandes/'.$commande->id)->assertOk()->getContent();
        // Les coordonnées ne sont rendues que via /api après acceptation.
        $this->assertStringNotContainsString('22880001122', $contenu);
    }

    public function test_api_ne_rend_pas_coordonnees_avant_acceptation(): void
    {
        $producteur = $this->producteur();
        $producteur->update(['telephone' => '22880001122']);
        $commande = $this->commande(null, $this->annonce($producteur), 'en_attente');

        Sanctum::actingAs($commande->acheteur);
        $reponse = $this->getJson('/api/commandes/'.$commande->id)->assertOk();
        $this->assertStringNotContainsString('22880001122', $reponse->getContent());
        $this->assertArrayNotHasKey('coordonnees', $reponse->json());
    }

    public function test_xss_dans_titre_annonce_sur_page_commande_formulaire(): void
    {
        $this->actingAs($this->utilisateur());
        $annonce = $this->annonce();
        $annonce->update(['titre' => '<script>alert(1)</script>']);
        $contenu = $this->get('/commande/nouvelle/'.$annonce->id)->assertOk()->getContent();
        // Le titre est affiché via x-text (échappé par Alpine) ou {{ }}.
        $this->assertStringNotContainsString('<script>alert(1)</script>', $contenu);
    }
}

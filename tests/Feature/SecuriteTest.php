<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Besoin;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Proposition;
use App\Models\Signalement;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests de durcissement S6 : prix de proposition, audit des routes (IDOR
 * et rôles), mass assignment, politique de mot de passe, en-têtes,
 * upload réel et limitations.
 */
class SecuriteTest extends TestCase
{
    use RefreshDatabase;

    private function producteur(string $email = 'prod@test.tg'): Utilisateur
    {
        $u = Utilisateur::create([
            'nom' => 'Producteur Test', 'email' => $email,
            'mot_de_passe' => 'MotDePasse2026', 'role' => 'producteur',
            'ville' => 'Kpalimé', 'region' => 'Plateaux', 'statut' => 'actif',
        ]);
        $u->profilProducteur()->create(['localite' => 'Kpalimé', 'region' => 'Plateaux']);
        return $u;
    }

    private function acheteur(string $email = 'ach@test.tg'): Utilisateur
    {
        return Utilisateur::create([
            'nom' => 'Acheteur Test', 'email' => $email,
            'mot_de_passe' => 'MotDePasse2026', 'role' => 'acheteur',
            'type_acheteur' => 'restaurant', 'ville' => 'Lomé',
            'region' => 'Maritime', 'statut' => 'actif',
        ]);
    }

    private function admin(): Utilisateur
    {
        return Utilisateur::create([
            'nom' => 'Admin', 'email' => 'admin@test.tg', 'mot_de_passe' => 'MotDePasse2026',
            'role' => 'admin', 'ville' => 'Lomé', 'region' => 'Maritime', 'statut' => 'actif',
        ]);
    }

    private function annonceDe(Utilisateur $p, float $prix = 2800, float $stock = 100): Annonce
    {
        return Annonce::create([
            'producteur_id' => $p->id,
            'categorie_id' => Categorie::firstOrCreate(['nom' => 'Légumes'], ['description' => 'x'])->id,
            'titre' => 'Annonce', 'description' => 'd', 'quantite_disponible' => $stock,
            'unite' => 'kg', 'prix_unitaire' => $prix, 'quantite_min' => 1,
            'localite' => 'Kpalimé', 'region' => 'Plateaux',
            'date_disponibilite' => '2026-12-30', 'statut' => 'active',
        ]);
    }

    // ---------- 0. Correctif S4 : prix de la proposition ----------

    public function test_prix_convenu_vient_de_la_proposition_quand_retenue(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 2800);
        $besoin = Besoin::create([
            'acheteur_id' => $acheteur->id, 'categorie_id' => $annonce->categorie_id,
            'produit' => 'Tomates', 'quantite' => 50, 'unite' => 'kg',
            'lieu_livraison' => 'Lomé', 'date_souhaitee' => now()->addDays(5)->toDateString(),
            'date_expiration' => now()->addDays(5)->toDateString(),
            'statut' => 'ouvert',
        ]);
        $prop = Proposition::create([
            'besoin_id' => $besoin->id, 'producteur_id' => $producteur->id,
            'annonce_id' => $annonce->id, 'quantite' => 20, 'prix_unitaire' => 2500, 'statut' => 'en_attente',
        ]);

        Sanctum::actingAs($acheteur);
        $ret = $this->patchJson("/api/propositions/{$prop->id}/retenir")->assertCreated();
        $commandeId = $ret->json('commande.id');

        Sanctum::actingAs($producteur);
        $this->patchJson("/api/commandes/{$commandeId}/accepter")->assertOk();

        $commande = Commande::find($commandeId);
        $this->assertSame('2500.00', $commande->prix_convenu);   // prix PROPOSÉ, pas 2800
        $this->assertSame('50000.00', $commande->montant_indicatif); // 20 × 2500
    }

    public function test_commande_directe_garde_le_prix_de_l_annonce(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 2800);

        Sanctum::actingAs($acheteur);
        $c = $this->postJson('/api/commandes', ['annonce_id' => $annonce->id, 'quantite' => 10])->assertCreated();
        $id = $c->json('commande.id');

        Sanctum::actingAs($producteur);
        $this->patchJson("/api/commandes/{$id}/accepter")->assertOk();

        $this->assertSame('2800.00', Commande::find($id)->prix_convenu);
    }

    // ---------- 1. Audit des routes : sans jeton -> 401 ----------

    public function test_toutes_les_routes_protegees_exigent_un_jeton(): void
    {
        // Routes publiques assumées (liste explicite, vérifiée à la main).
        $publiques = [
            'api/ping', 'api/categories', 'api/annonces', 'api/annonces/{annonce}',
            'api/producteurs/{producteur}/avis', 'api/inscription', 'api/connexion',
        ];

        $echoue = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/') || in_array($uri, $publiques, true)) {
                continue;
            }
            $url = '/'.preg_replace('/\{[^}]+\}/', '1', $uri);
            $methode = $route->methods()[0];
            $reponse = $this->call($methode, $url, [], [], [], ['HTTP_ACCEPT' => 'application/json']);
            if ($reponse->status() !== 401) {
                $echoue[] = "$methode $uri -> {$reponse->status()}";
            }
        }

        $this->assertSame([], $echoue, 'Routes protégées sans 401 : '.implode(' | ', $echoue));
    }

    public function test_jeton_suspendu_403_meme_route_sensible(): void
    {
        $user = $this->acheteur();
        Sanctum::actingAs($user);
        $user->forceFill(['statut' => 'suspendu'])->save();

        $this->getJson('/api/moi')->assertForbidden();
        $this->getJson('/api/acheteur/commandes')->assertForbidden();
        $this->getJson('/api/admin/indicateurs')->assertForbidden();
    }

    public function test_mauvais_role_403_sur_routes_admin_et_roles(): void
    {
        Sanctum::actingAs($this->acheteur());
        $this->getJson('/api/admin/indicateurs')->assertForbidden();
        $this->getJson('/api/admin/journal')->assertForbidden();
        $this->getJson('/api/producteur/statistiques')->assertForbidden();

        Sanctum::actingAs($this->producteur());
        $this->getJson('/api/acheteur/commandes')->assertForbidden();
        $this->getJson('/api/admin/utilisateurs')->assertForbidden();
    }

    // ---------- IDOR ----------

    public function test_idor_commandes_besoins_propositions_notifications(): void
    {
        $a1 = $this->acheteur('a1@test.tg');
        $a2 = $this->acheteur('a2@test.tg');
        $p1 = $this->producteur('p1@test.tg');
        $p2 = $this->producteur('p2@test.tg');
        $annonce = $this->annonceDe($p1);

        $commande = Commande::create([
            'reference' => 'CMD-IDOR-1', 'acheteur_id' => $a1->id, 'annonce_id' => $annonce->id,
            'quantite' => 5, 'montant_indicatif' => 5000, 'statut' => 'en_attente',
        ]);
        $besoin = Besoin::create([
            'acheteur_id' => $a1->id, 'categorie_id' => $annonce->categorie_id,
            'produit' => 'X', 'quantite' => 1, 'unite' => 'kg', 'lieu_livraison' => 'L',
            'date_souhaitee' => now()->addDays(3)->toDateString(),
            'date_expiration' => now()->addDays(3)->toDateString(), 'statut' => 'ouvert',
        ]);
        $prop = Proposition::create([
            'besoin_id' => $besoin->id, 'producteur_id' => $p1->id, 'annonce_id' => $annonce->id,
            'quantite' => 1, 'prix_unitaire' => 100, 'statut' => 'en_attente',
        ]);
        $notif = \App\Models\Notification::create(['utilisateur_id' => $a1->id, 'type' => 't', 'message' => 'm', 'lu' => false]);
        $sig = Signalement::create(['auteur_id' => $a1->id, 'annonce_id' => $annonce->id, 'motif' => 'm', 'statut' => 'ouvert']);

        // Un autre acheteur : rien n'est accessible.
        Sanctum::actingAs($a2);
        $this->getJson("/api/commandes/{$commande->id}")->assertForbidden();
        $this->getJson("/api/besoins/{$besoin->id}/propositions")->assertForbidden();
        $this->patchJson("/api/commandes/{$commande->id}/annuler", ['motif' => 'x'])->assertForbidden();
        $this->patchJson("/api/notifications/{$notif->id}/lue")->assertNotFound();
        $this->getJson('/api/mes-signalements')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('signalement', ['id' => $sig->id, 'statut' => 'ouvert']);

        // Un autre producteur : ni annonce, ni commande, ni proposition d'autrui.
        Sanctum::actingAs($p2);
        $this->putJson("/api/annonces/{$annonce->id}", ['titre' => 'hack'])->assertForbidden();
        $this->deleteJson("/api/annonces/{$annonce->id}")->assertForbidden();
        $this->patchJson("/api/commandes/{$commande->id}/accepter")->assertForbidden();
        $this->patchJson("/api/propositions/{$prop->id}/retirer")->assertForbidden();
        $this->getJson('/api/producteur/commandes')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/producteur/propositions')->assertOk()->assertJsonCount(0, 'data');
    }

    // ---------- Mass assignment ----------

    public function test_mass_assignment_role_statut_prix_sans_effet(): void
    {
        // role=admin à l'inscription → refusé par la validation.
        $this->postJson('/api/inscription', [
            'nom' => 'X', 'email' => 'x@test.tg', 'mot_de_passe' => 'MotDePasse2026',
            'mot_de_passe_confirmation' => 'MotDePasse2026', 'role' => 'admin',
            'ville' => 'Lomé', 'region' => 'Maritime',
        ])->assertUnprocessable();

        // statut/role dans PUT /api/moi → ignorés.
        $acheteur = $this->acheteur();
        Sanctum::actingAs($acheteur);
        $this->putJson('/api/moi', ['nom' => 'Nouveau', 'statut' => 'suspendu', 'role' => 'admin'])
            ->assertOk();
        $frais = $acheteur->fresh();
        $this->assertSame('acheteur', $frais->role);
        $this->assertSame('actif', $frais->statut);
        $this->assertSame('Nouveau', $frais->nom);

        // Champs de commande injectés → ignorés (statut reste en_attente).
        $producteur = $this->producteur();
        $annonce = $this->annonceDe($producteur);
        $autre = $this->acheteur('autre@test.tg');
        Sanctum::actingAs($autre);
        $c = $this->postJson('/api/commandes', [
            'annonce_id' => $annonce->id, 'quantite' => 5,
            'statut' => 'terminee', 'prix_convenu' => 1, 'acheteur_id' => $acheteur->id,
        ])->assertCreated();
        $this->assertSame('en_attente', $c->json('commande.statut'));
        $this->assertSame($autre->id, $c->json('commande.acheteur_id'));
    }

    // ---------- Mot de passe : politique et absence des réponses ----------

    public function test_mot_de_passe_courant_et_court_refuses(): void
    {
        $this->postJson('/api/inscription', [
            'nom' => 'X', 'email' => 'y@test.tg', 'mot_de_passe' => 'password',
            'mot_de_passe_confirmation' => 'password', 'role' => 'acheteur',
            'type_acheteur' => 'particulier', 'ville' => 'Lomé', 'region' => 'Maritime',
        ])->assertUnprocessable()->assertJsonValidationErrors('mot_de_passe');

        $this->postJson('/api/inscription', [
            'nom' => 'X', 'email' => 'y@test.tg', 'mot_de_passe' => '12345678',
            'mot_de_passe_confirmation' => '12345678', 'role' => 'acheteur',
            'type_acheteur' => 'particulier', 'ville' => 'Lomé', 'region' => 'Maritime',
        ])->assertUnprocessable()->assertJsonValidationErrors('mot_de_passe');

        $this->postJson('/api/inscription', [
            'nom' => 'X', 'email' => 'y@test.tg', 'mot_de_passe' => 'court',
            'mot_de_passe_confirmation' => 'court', 'role' => 'acheteur',
            'type_acheteur' => 'particulier', 'ville' => 'Lomé', 'region' => 'Maritime',
        ])->assertUnprocessable()->assertJsonValidationErrors('mot_de_passe');
    }

    public function test_mot_de_passe_jamais_dans_les_reponses(): void
    {
        $acheteur = $this->acheteur();
        $admin = $this->admin();

        Sanctum::actingAs($acheteur);
        $this->getJson('/api/moi')->assertOk()
            ->assertJsonMissingPath('mot_de_passe')
            ->assertDontSee('mot_de_passe')
            ->assertDontSee($acheteur->mot_de_passe);

        Sanctum::actingAs($admin);
        $reponse = $this->getJson('/api/admin/utilisateurs')->assertOk();
        $this->assertStringNotContainsString('mot_de_passe', $reponse->getContent());
        $this->assertStringNotContainsString('password', $reponse->getContent());
    }

    // ---------- Upload : contenu réel vérifié ----------

    public function test_photo_php_renomme_jpg_refuse(): void
    {
        Storage::fake('public');
        $producteur = $this->producteur();
        $annonce = $this->annonceDe($producteur);
        Sanctum::actingAs($producteur);

        // Fichier texte déguisé en .jpg : le mimetype réel n'est pas image/*.
        $faux = UploadedFile::fake()->create('evil.jpg', 50, 'text/plain');
        $this->postJson("/api/annonces/{$annonce->id}/photo", ['photo' => $faux])
            ->assertUnprocessable();
    }

    // ---------- En-têtes et limites ----------

    public function test_en_tetes_securite_presents(): void
    {
        $this->getJson('/api/ping')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_limitation_globale_60_par_minute(): void
    {
        $user = $this->acheteur();
        Sanctum::actingAs($user);

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/moi')->assertOk();
        }
        $this->getJson('/api/moi')->assertStatus(429);
    }

    public function test_cors_origine_unique_et_sanctum_24h(): void
    {
        $this->assertSame(['http://localhost:3000'], config('cors.allowed_origins'));
        $this->assertSame(24 * 60, config('sanctum.expiration'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests du middleware de rôle (403 JSON) et des routes de ping par rôle.
 */
class RolesTest extends TestCase
{
    use RefreshDatabase;

    private function utilisateur(string $role): Utilisateur
    {
        return Utilisateur::create([
            'nom' => 'User '.$role,
            'email' => $role.'@test.tg',
            'mot_de_passe' => 'MotDePasse2026',
            'role' => $role,
            'type_acheteur' => $role === 'acheteur' ? 'particulier' : null,
            'ville' => 'Lomé',
            'region' => 'Maritime',
            'statut' => 'actif',
        ]);
    }

    public function test_route_producteur_acceptee_pour_producteur(): void
    {
        Sanctum::actingAs($this->utilisateur('producteur'));
        $this->getJson('/api/producteur/ping')->assertOk()->assertJsonPath('role', 'producteur');
    }

    public function test_route_acheteur_acceptee_pour_acheteur(): void
    {
        Sanctum::actingAs($this->utilisateur('acheteur'));
        $this->getJson('/api/acheteur/ping')->assertOk()->assertJsonPath('role', 'acheteur');
    }

    public function test_route_admin_acceptee_pour_admin(): void
    {
        Sanctum::actingAs($this->utilisateur('admin'));
        $this->getJson('/api/admin/ping')->assertOk()->assertJsonPath('role', 'admin');
    }

    public function test_acheteur_refuse_sur_route_admin(): void
    {
        Sanctum::actingAs($this->utilisateur('acheteur'));
        $this->getJson('/api/admin/ping')->assertForbidden();
    }

    public function test_producteur_refuse_sur_route_acheteur(): void
    {
        Sanctum::actingAs($this->utilisateur('producteur'));
        $this->getJson('/api/acheteur/ping')->assertForbidden();
    }

    public function test_admin_refuse_sur_route_producteur(): void
    {
        Sanctum::actingAs($this->utilisateur('admin'));
        $this->getJson('/api/producteur/ping')->assertForbidden();
    }

    public function test_route_protegee_sans_jeton_repond_401(): void
    {
        $this->getJson('/api/admin/utilisateurs')->assertUnauthorized();
        $this->getJson('/api/producteur/ping')->assertUnauthorized();
    }

    public function test_les_routes_de_role_repondent_en_json(): void
    {
        Sanctum::actingAs($this->utilisateur('acheteur'));
        $reponse = $this->getJson('/api/admin/ping');
        $reponse->assertForbidden()->assertHeader('content-type', 'application/json');
    }
}

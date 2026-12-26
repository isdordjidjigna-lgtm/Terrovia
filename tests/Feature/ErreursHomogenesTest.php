<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests des réponses d'erreur homogènes et du limitation de débit.
 */
class ErreursHomogenesTest extends TestCase
{
    use RefreshDatabase;

    public function test_mauvaise_methode_repond_405_en_json(): void
    {
        // POST /api/ping n'existe pas : GET uniquement → 405.
        $this->postJson('/api/ping')->assertStatus(405);

        $reponse = $this->post('/api/ping');
        $reponse->assertStatus(405);
        $this->assertStringContainsString('application/json', (string) $reponse->headers->get('content-type'));
    }

    public function test_route_inexistante_repond_404_en_json(): void
    {
        $this->getJson('/api/route-inexistante')->assertNotFound();
    }

    public function test_limitation_de_debit_sur_connexion(): void
    {
        // throttle:6,1 → la 7e tentative en moins d'une minute est refusée.
        // Les identifiants incorrects répondent 401 (correctif S1-a).
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/connexion', [
                'identifiant' => 'personne@test.tg',
                'mot_de_passe' => 'mauvais',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/connexion', [
            'identifiant' => 'personne@test.tg',
            'mot_de_passe' => 'mauvais',
        ])->assertStatus(429);
    }

    public function test_limitation_de_debit_sur_inscription(): void
    {
        $payload = [
            'nom' => 'Test', 'email' => 'rate@test.tg', 'mot_de_passe' => 'MotDePasse2026',
            'mot_de_passe_confirmation' => 'MotDePasse2026', 'role' => 'acheteur',
            'type_acheteur' => 'particulier', 'ville' => 'Lomé', 'region' => 'Maritime',
        ];

        // On force des échecs de validation (email déjà pris) pour consommer le quota.
        Utilisateur::create([
            'nom' => 'X', 'email' => 'rate@test.tg', 'mot_de_passe' => 'x',
            'role' => 'acheteur', 'type_acheteur' => 'particulier',
            'ville' => 'Lomé', 'region' => 'Maritime', 'statut' => 'actif',
        ]);

        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/inscription', $payload)->assertUnprocessable();
        }

        $this->postJson('/api/inscription', $payload)->assertStatus(429);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests d'inscription, connexion et profil (étape S1).
 */
class AuthentificationTest extends TestCase
{
    use RefreshDatabase;

    private function payloadAcheteur(array $surcharge = []): array
    {
        return array_merge([
            'nom' => 'Acheteur Test',
            'email' => 'acheteur@test.tg',
            'mot_de_passe' => 'MotDePasse2026',
            'mot_de_passe_confirmation' => 'MotDePasse2026',
            'role' => 'acheteur',
            'type_acheteur' => 'particulier',
            'ville' => 'Lomé',
            'region' => 'Maritime',
        ], $surcharge);
    }

    public function test_inscription_acheteur_valide(): void
    {
        $reponse = $this->postJson('/api/inscription', $this->payloadAcheteur());

        $reponse->assertCreated()
            ->assertJsonPath('utilisateur.role', 'acheteur')
            ->assertJsonStructure(['utilisateur', 'token']);

        $this->assertDatabaseHas('utilisateur', [
            'email' => 'acheteur@test.tg',
            'role' => 'acheteur',
            'statut' => 'actif',
        ]);
    }

    public function test_inscription_producteur_cree_le_profil(): void
    {
        $reponse = $this->postJson('/api/inscription', $this->payloadAcheteur([
            'nom' => 'Producteur Test',
            'email' => 'producteur@test.tg',
            'role' => 'producteur',
            'type_acheteur' => null,
        ]));

        $reponse->assertCreated()->assertJsonPath('utilisateur.role', 'producteur');

        $utilisateur = Utilisateur::where('email', 'producteur@test.tg')->firstOrFail();
        $this->assertDatabaseHas('profil_producteur', ['utilisateur_id' => $utilisateur->id]);
    }

    public function test_inscription_refuse_le_role_admin(): void
    {
        $this->postJson('/api/inscription', $this->payloadAcheteur(['role' => 'admin']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    public function test_inscription_doublon_telephone_refuse(): void
    {
        Utilisateur::create([
            'nom' => 'Existant',
            'telephone' => '+22890000000',
            'email' => 'existant@test.tg',
            'mot_de_passe' => 'MotDePasse2026',
            'role' => 'acheteur',
            'type_acheteur' => 'particulier',
            'ville' => 'Lomé',
            'region' => 'Maritime',
            'statut' => 'actif',
        ]);

        $this->postJson('/api/inscription', $this->payloadAcheteur([
            'telephone' => '+22890000000',
            'email' => 'autre@test.tg',
        ]))->assertUnprocessable()->assertJsonValidationErrors('telephone');
    }

    public function test_inscription_sans_telephone_ni_email_refusee(): void
    {
        $this->postJson('/api/inscription', $this->payloadAcheteur([
            'telephone' => null,
            'email' => null,
        ]))->assertUnprocessable();
    }

    public function test_connexion_valide_par_email(): void
    {
        $this->postJson('/api/inscription', $this->payloadAcheteur());

        $reponse = $this->postJson('/api/connexion', [
            'identifiant' => 'acheteur@test.tg',
            'mot_de_passe' => 'MotDePasse2026',
        ]);

        $reponse->assertOk()
            ->assertJsonPath('utilisateur.email', 'acheteur@test.tg')
            ->assertJsonStructure(['utilisateur', 'token']);
    }

    public function test_connexion_valide_par_telephone(): void
    {
        $this->postJson('/api/inscription', $this->payloadAcheteur(['telephone' => '+22891111111']));

        $this->postJson('/api/connexion', [
            'identifiant' => '+22891111111',
            'mot_de_passe' => 'MotDePasse2026',
        ])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_connexion_mauvais_mot_de_passe(): void
    {
        $this->postJson('/api/inscription', $this->payloadAcheteur());

        $this->postJson('/api/connexion', [
            'identifiant' => 'acheteur@test.tg',
            'mot_de_passe' => 'mauvais-mdp',
        ])->assertUnauthorized()->assertJson(['message' => 'Identifiants incorrects.']);
    }

    public function test_connexion_compte_suspendu_refuse(): void
    {
        $utilisateur = Utilisateur::create([
            'nom' => 'Suspendu',
            'email' => 'suspendu@test.tg',
            'mot_de_passe' => 'MotDePasse2026',
            'role' => 'acheteur',
            'type_acheteur' => 'particulier',
            'ville' => 'Lomé',
            'region' => 'Maritime',
            'statut' => 'suspendu',
        ]);

        $this->postJson('/api/connexion', [
            'identifiant' => 'suspendu@test.tg',
            'mot_de_passe' => 'MotDePasse2026',
        ])->assertForbidden()->assertJson(['message' => 'Ce compte est suspendu. Contactez un administrateur pour plus d’informations.']);
    }

    public function test_moi_sans_jeton_repond_401(): void
    {
        $this->getJson('/api/moi')->assertUnauthorized();
    }

    public function test_deconnexion_revoque_le_jeton(): void
    {
        $utilisateur = Utilisateur::create([
            'nom' => 'Test',
            'email' => 'test@test.tg',
            'mot_de_passe' => 'MotDePasse2026',
            'role' => 'acheteur',
            'type_acheteur' => 'particulier',
            'ville' => 'Lomé',
            'region' => 'Maritime',
            'statut' => 'actif',
        ]);

        $jeton = $utilisateur->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$jeton)
            ->postJson('/api/deconnexion')
            ->assertOk();

        // Le jeton est bien supprimé de la table personal_access_tokens.
        $this->assertSame(0, $utilisateur->tokens()->count());
    }

    public function test_le_mot_de_passe_n_apparait_jamais_dans_les_reponses(): void
    {
        $this->postJson('/api/inscription', $this->payloadAcheteur());

        $connexion = $this->postJson('/api/connexion', [
            'identifiant' => 'acheteur@test.tg',
            'mot_de_passe' => 'MotDePasse2026',
        ])->assertOk();

        $this->assertArrayNotHasKey('mot_de_passe', $connexion->json('utilisateur'));
        $this->assertStringNotContainsString('MotDePasse2026', $connexion->getContent());

        Sanctum::actingAs(Utilisateur::first());
        $moi = $this->getJson('/api/moi')->assertOk();
        $this->assertArrayNotHasKey('mot_de_passe', $moi->json('utilisateur'));
    }

    public function test_mise_a_jour_profil_ne_touche_pas_role_ni_statut(): void
    {
        $utilisateur = Utilisateur::create([
            'nom' => 'Ancien Nom',
            'email' => 'profil@test.tg',
            'mot_de_passe' => 'MotDePasse2026',
            'role' => 'acheteur',
            'type_acheteur' => 'restaurant',
            'ville' => 'Lomé',
            'region' => 'Maritime',
            'statut' => 'actif',
        ]);

        Sanctum::actingAs($utilisateur);

        $this->putJson('/api/moi', [
            'nom' => 'Nouveau Nom',
            'ville' => 'Kara',
            'role' => 'admin',          // tentative de modification : ignorée
            'statut' => 'suspendu',     // tentative de modification : ignorée
        ])->assertOk()->assertJsonPath('utilisateur.nom', 'Nouveau Nom');

        $utilisateur->refresh();
        $this->assertSame('acheteur', $utilisateur->role);
        $this->assertSame('actif', $utilisateur->statut);
        $this->assertSame('Kara', $utilisateur->ville);
    }
}

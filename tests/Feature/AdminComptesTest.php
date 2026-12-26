<?php

namespace Tests\Feature;

use App\Models\JournalAction;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests de l'administration des comptes (rôle admin).
 */
class AdminComptesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Utilisateur
    {
        return Utilisateur::create([
            'nom' => 'Admin Test',
            'email' => 'admin@test.tg',
            'mot_de_passe' => 'MotDePasse2026',
            'role' => 'admin',
            'ville' => 'Lomé',
            'region' => 'Maritime',
            'statut' => 'actif',
        ]);
    }

    private function acheteur(string $email = 'a@test.tg'): Utilisateur
    {
        return Utilisateur::create([
            'nom' => 'Acheteur Test',
            'email' => $email,
            'mot_de_passe' => 'MotDePasse2026',
            'role' => 'acheteur',
            'type_acheteur' => 'particulier',
            'ville' => 'Lomé',
            'region' => 'Maritime',
            'statut' => 'actif',
        ]);
    }

    public function test_admin_peut_lister_les_utilisateurs(): void
    {
        $this->acheteur();
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/admin/utilisateurs')
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page']);
    }

    public function test_liste_filtre_par_role_et_recherche(): void
    {
        $this->acheteur('kossi@test.tg');
        Utilisateur::create([
            'nom' => 'Autre', 'email' => 'autre@test.tg', 'mot_de_passe' => 'x',
            'role' => 'producteur', 'ville' => 'Kara', 'region' => 'Kara', 'statut' => 'actif',
        ]);
        Sanctum::actingAs($this->admin());

        $reponse = $this->getJson('/api/admin/utilisateurs?role=acheteur&q=kossi');
        $reponse->assertOk();
        $this->assertCount(1, $reponse->json('data'));
        $this->assertSame('kossi@test.tg', $reponse->json('data.0.email'));
    }

    public function test_suspendre_sans_motif_repond_422(): void
    {
        $cible = $this->acheteur();
        Sanctum::actingAs($this->admin());

        $this->patchJson("/api/admin/utilisateurs/{$cible->id}/suspendre", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('motif');
    }

    public function test_suspendre_avec_motif_suspend_et_journalise(): void
    {
        $admin = $this->admin();
        $cible = $this->acheteur();
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/utilisateurs/{$cible->id}/suspendre", [
            'motif' => 'Annonces frauduleuses signalées',
        ])->assertOk()->assertJsonPath('utilisateur.statut', 'suspendu');

        $this->assertDatabaseHas('journal_action', [
            'admin_id' => $admin->id,
            'action' => 'suspendre_utilisateur',
            'cible_type' => 'utilisateur',
            'cible_id' => $cible->id,
            'motif' => 'Annonces frauduleuses signalées',
        ]);
    }

    public function test_reactiver_avec_motif_reactive_et_journalise(): void
    {
        $admin = $this->admin();
        $cible = $this->acheteur();
        $cible->update(['statut' => 'suspendu']);
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/utilisateurs/{$cible->id}/reactiver", [
            'motif' => 'Situation régularisée',
        ])->assertOk()->assertJsonPath('utilisateur.statut', 'actif');

        $this->assertDatabaseHas('journal_action', [
            'admin_id' => $admin->id,
            'action' => 'reactiver_utilisateur',
            'cible_id' => $cible->id,
        ]);
    }

    public function test_suspendre_revoque_tous_les_jetons_du_compte(): void
    {
        $admin = $this->admin();
        $cible = $this->acheteur();
        $cible->createToken('app1');
        $cible->createToken('app2');
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/utilisateurs/{$cible->id}/suspendre", [
            'motif' => 'Comportement suspect',
        ])->assertOk();

        $this->assertSame(0, $cible->tokens()->count());
    }

    public function test_compte_suspendu_avec_jeton_revoque_repond_401(): void
    {
        $admin = $this->admin();
        $cible = $this->acheteur();
        $jetonCible = $cible->createToken('test')->plainTextToken;
        $jetonAdmin = $admin->createToken('admin')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$jetonAdmin)
            ->patchJson("/api/admin/utilisateurs/{$cible->id}/suspendre", [
                'motif' => 'Comportement suspect',
            ])->assertOk();

        // withHeader et le guard Sanctum persistent entre requêtes d'un même
        // test : on réinitialise les deux avant la requête suivante.
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$jetonCible)
            ->getJson('/api/moi')
            ->assertUnauthorized();
    }

    public function test_compte_suspendu_avec_jeton_encore_valide_repond_403(): void
    {
        // Suspension directe en base SANS révocation : le jeton reste valide,
        // le middleware compte.actif doit quand même bloquer (403).
        $cible = $this->acheteur();
        $jeton = $cible->createToken('test')->plainTextToken;
        $cible->update(['statut' => 'suspendu']);

        $this->withHeader('Authorization', 'Bearer '.$jeton)
            ->getJson('/api/moi')
            ->assertForbidden()
            ->assertJson(['message' => 'Ce compte est suspendu. Contactez un administrateur pour plus d’informations.']);
    }

    public function test_un_admin_ne_peut_pas_se_suspendre_lui_meme(): void
    {
        $admin = $this->admin();
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/utilisateurs/{$admin->id}/suspendre", [
            'motif' => 'Test auto-suspension',
        ])->assertForbidden();

        $this->assertSame('actif', $admin->fresh()->statut);
    }

    public function test_acheteur_refuse_sur_routes_admin(): void
    {
        Sanctum::actingAs($this->acheteur());
        $this->getJson('/api/admin/utilisateurs')->assertForbidden();
        $this->patchJson('/api/admin/utilisateurs/1/suspendre', ['motif' => 'x'])->assertForbidden();
    }

    public function test_suspendre_utilisateur_inexistant_repond_404(): void
    {
        Sanctum::actingAs($this->admin());
        $this->patchJson('/api/admin/utilisateurs/99999/suspendre', ['motif' => 'x'])
            ->assertNotFound();
    }

    public function test_les_reponses_erreur_sont_en_json(): void
    {
        Sanctum::actingAs($this->admin());
        $reponse = $this->patchJson('/api/admin/utilisateurs/99999/suspendre', ['motif' => 'x']);
        $reponse->assertNotFound()->assertHeader('content-type', 'application/json');
    }
}

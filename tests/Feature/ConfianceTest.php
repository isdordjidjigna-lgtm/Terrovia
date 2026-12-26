<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Avis;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\JournalAction;
use App\Models\Notification;
use App\Models\Signalement;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests S5 : avis, signalements, journal, notifications, indicateurs.
 */
class ConfianceTest extends TestCase
{
    use RefreshDatabase;

    private function producteur(string $email = 'prod@test.tg'): Utilisateur
    {
        $u = Utilisateur::create([
            'nom' => 'Producteur Test', 'email' => $email,
            'telephone' => '90'.random_int(10000000, 99999999), 'mot_de_passe' => 'MotDePasse2026',
            'role' => 'producteur', 'ville' => 'Kpalimé', 'region' => 'Plateaux', 'statut' => 'actif',
        ]);
        $u->profilProducteur()->create(['localite' => 'Kpalimé', 'region' => 'Plateaux']);
        return $u;
    }

    private function acheteur(string $email = 'ach@test.tg'): Utilisateur
    {
        return Utilisateur::create([
            'nom' => 'Acheteur Test', 'email' => $email,
            'telephone' => '91'.random_int(10000000, 99999999), 'mot_de_passe' => 'MotDePasse2026',
            'role' => 'acheteur', 'type_acheteur' => 'restaurant',
            'ville' => 'Lomé', 'region' => 'Maritime', 'statut' => 'actif',
        ]);
    }

    private function admin(): Utilisateur
    {
        return Utilisateur::create([
            'nom' => 'Admin Test', 'email' => 'admin@test.tg', 'mot_de_passe' => 'MotDePasse2026',
            'role' => 'admin', 'ville' => 'Lomé', 'region' => 'Maritime', 'statut' => 'actif',
        ]);
    }

    private function annonceDe(Utilisateur $p, float $stock = 100): Annonce
    {
        return Annonce::create([
            'producteur_id' => $p->id,
            'categorie_id' => Categorie::firstOrCreate(['nom' => 'Légumes'], ['description' => 'x'])->id,
            'titre' => 'Tomate', 'description' => 'd', 'quantite_disponible' => $stock,
            'unite' => 'kg', 'prix_unitaire' => 400, 'quantite_min' => 1,
            'localite' => 'Kpalimé', 'region' => 'Plateaux',
            'date_disponibilite' => '2026-12-30', 'statut' => 'active',
        ]);
    }

    private function commandeTerminee(Utilisateur $acheteur, Utilisateur $producteur): Commande
    {
        $annonce = $this->annonceDe($producteur);
        return Commande::create([
            'reference' => 'CMD-TEST-'.uniqid(), 'acheteur_id' => $acheteur->id,
            'annonce_id' => $annonce->id, 'quantite' => 10,
            'prix_convenu' => 400, 'montant_indicatif' => 4000,
            'statut' => 'terminee', 'accepted_at' => now()->subDay(), 'terminated_at' => now(),
        ]);
    }

    // ---------- Avis ----------

    public function test_avis_apres_commande_terminee(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $commande = $this->commandeTerminee($acheteur, $producteur);

        Sanctum::actingAs($acheteur);
        $this->postJson("/api/commandes/{$commande->id}/avis", ['note' => 5, 'commentaire' => 'Excellent'])
            ->assertCreated();

        $this->assertDatabaseHas('avis', [
            'commande_id' => $commande->id, 'auteur_id' => $acheteur->id,
            'destinataire_id' => $producteur->id, 'note' => 5,
        ]);
        $this->assertDatabaseHas('notification', ['utilisateur_id' => $producteur->id, 'type' => 'avis_recu']);
    }

    public function test_avis_refuse_avant_terminaison(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $commande = $this->commandeTerminee($acheteur, $producteur);
        $commande->update(['statut' => 'acceptee', 'terminated_at' => null]);

        Sanctum::actingAs($acheteur);
        $this->postJson("/api/commandes/{$commande->id}/avis", ['note' => 4])->assertStatus(409);
    }

    public function test_avis_refuse_hors_parties(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $tiers = $this->acheteur('tiers@test.tg');
        $commande = $this->commandeTerminee($acheteur, $producteur);

        Sanctum::actingAs($tiers);
        $this->postJson("/api/commandes/{$commande->id}/avis", ['note' => 4])->assertForbidden();
    }

    public function test_avis_doublon_409_et_notes_invalides_422(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $commande = $this->commandeTerminee($acheteur, $producteur);

        Sanctum::actingAs($acheteur);
        $this->postJson("/api/commandes/{$commande->id}/avis", ['note' => 0])->assertUnprocessable();
        $this->postJson("/api/commandes/{$commande->id}/avis", ['note' => 6])->assertUnprocessable();
        $this->postJson("/api/commandes/{$commande->id}/avis", ['note' => 4])->assertCreated();
        $this->postJson("/api/commandes/{$commande->id}/avis", ['note' => 3])->assertStatus(409);
    }

    public function test_avis_publics_moyenne_et_masquage(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $admin = $this->admin();
        $c1 = $this->commandeTerminee($acheteur, $producteur);
        $c2 = $this->commandeTerminee($this->acheteur('a2@test.tg'), $producteur);

        Avis::create(['commande_id' => $c1->id, 'auteur_id' => $acheteur->id, 'destinataire_id' => $producteur->id, 'note' => 4, 'masque' => false]);
        Avis::create(['commande_id' => $c2->id, 'auteur_id' => $c2->acheteur_id, 'destinataire_id' => $producteur->id, 'note' => 2, 'masque' => true]);

        // Public : seul l'avis non masqué compte → moyenne 4.
        $this->getJson("/api/producteurs/{$producteur->id}/avis")
            ->assertOk()
            ->assertJsonPath('note_moyenne', 4)
            ->assertJsonPath('nombre_avis', 1);

        // Masquage sans motif → 422 ; avec motif → journalisé.
        $avisId = Avis::where('masque', false)->first()->id;
        Sanctum::actingAs($admin);
        $this->patchJson("/api/admin/avis/{$avisId}/masquer", [])->assertUnprocessable();
        $this->patchJson("/api/admin/avis/{$avisId}/masquer", ['motif' => 'Insulte'])
            ->assertOk()->assertJsonPath('avis.masque', true);
        $this->assertDatabaseHas('journal_action', ['action' => 'masquer_avis', 'cible_type' => 'avis', 'cible_id' => $avisId]);

        // Plus d'avis public.
        $this->getJson("/api/producteurs/{$producteur->id}/avis")->assertJsonPath('nombre_avis', 0);
    }

    public function test_aucune_route_de_modification_avis(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $avis = Avis::create([
            'commande_id' => $this->commandeTerminee($acheteur, $producteur)->id,
            'auteur_id' => $acheteur->id, 'destinataire_id' => $producteur->id, 'note' => 5,
        ]);
        $reponse = $this->putJson("/api/admin/avis/{$avis->id}", ['note' => 1]);
        $this->assertTrue(in_array($reponse->status(), [404, 405], true));
        $this->patchJson("/api/avis/{$avis->id}", ['note' => 1])->assertNotFound();
    }

    // ---------- Signalements ----------

    public function test_signalement_annonce_et_compte(): void
    {
        $user = $this->acheteur();
        $producteur = $this->producteur();
        $annonce = $this->annonceDe($producteur);
        $cible = $this->producteur('cible@test.tg');

        Sanctum::actingAs($user);
        $this->postJson('/api/signalements', ['annonce_id' => $annonce->id, 'compte_vise_id' => $cible->id, 'motif' => 'arnaque'])
            ->assertUnprocessable(); // les deux cibles
        $this->postJson('/api/signalements', ['motif' => 'vide'])->assertUnprocessable(); // aucune cible
        $this->postJson('/api/signalements', ['compte_vise_id' => $user->id, 'motif' => 'moi'])
            ->assertUnprocessable(); // auto-signalement

        $this->postJson('/api/signalements', ['annonce_id' => $annonce->id, 'motif' => 'Prix trompeur'])
            ->assertCreated();
        // Doublon ouvert → 409.
        $this->postJson('/api/signalements', ['annonce_id' => $annonce->id, 'motif' => 'Encore'])
            ->assertStatus(409);
        $this->postJson('/api/signalements', ['compte_vise_id' => $cible->id, 'motif' => 'Comportement'])
            ->assertCreated();
    }

    public function test_signalement_propre_annonce_refuse(): void
    {
        $producteur = $this->producteur();
        $annonce = $this->annonceDe($producteur);
        Sanctum::actingAs($producteur);
        $this->postJson('/api/signalements', ['annonce_id' => $annonce->id, 'motif' => 'test'])
            ->assertUnprocessable();
    }

    public function test_admin_traite_signalement_avec_motif_et_journal(): void
    {
        $auteur = $this->acheteur();
        $producteur = $this->producteur();
        $annonce = $this->annonceDe($producteur);
        Sanctum::actingAs($auteur);
        $sig = $this->postJson('/api/signalements', ['annonce_id' => $annonce->id, 'motif' => 'arnaque'])->json('signalement.id');

        $admin = $this->admin();
        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/signalements?statut=ouvert')->assertOk()->assertJsonCount(1, 'data');

        // traite sans motif → 422 ; avec motif → OK + journal + notification.
        $this->patchJson("/api/admin/signalements/{$sig}", ['statut' => 'traite'])->assertUnprocessable();
        $this->patchJson("/api/admin/signalements/{$sig}", ['statut' => 'traite', 'decision_motif' => 'Annonce masquée'])
            ->assertOk()->assertJsonPath('signalement.statut', 'traite');
        $this->assertDatabaseHas('journal_action', ['action' => 'traiter_signalement', 'cible_type' => 'signalement', 'cible_id' => $sig]);
        $this->assertDatabaseHas('notification', ['utilisateur_id' => $auteur->id, 'type' => 'signalement_traite']);
    }

    public function test_mes_signalements_isoles(): void
    {
        $user = $this->acheteur();
        $producteur = $this->producteur();
        Sanctum::actingAs($user);
        $this->postJson('/api/signalements', ['compte_vise_id' => $producteur->id, 'motif' => 'x'])->assertCreated();

        Sanctum::actingAs($this->acheteur('autre@test.tg'));
        $this->getJson('/api/mes-signalements')->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($user);
        $this->getJson('/api/mes-signalements')->assertOk()->assertJsonCount(1, 'data');
    }

    // ---------- Journal ----------

    public function test_actions_admin_ecrivent_au_journal_et_403_non_admin(): void
    {
        $admin = $this->admin();
        $cible = $this->producteur();
        $ach = $this->acheteur();
        $annonce = $this->annonceDe($cible);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/admin/utilisateurs/{$ach->id}/suspendre", ['motif' => 'Fraude'])->assertOk();
        $this->patchJson("/api/admin/annonces/{$annonce->id}/masquer", ['motif' => 'Prix faux'])->assertOk();

        $this->assertDatabaseHas('journal_action', ['action' => 'suspendre_utilisateur', 'cible_type' => 'utilisateur', 'cible_id' => $ach->id]);
        $this->assertDatabaseHas('journal_action', ['action' => 'masquer_annonce', 'cible_type' => 'annonce', 'cible_id' => $annonce->id]);

        $this->getJson('/api/admin/journal')->assertOk()->assertJsonCount(2, 'data');

        Sanctum::actingAs($ach->fresh()); // suspendu → 403 via compte.actif
        $this->getJson('/api/admin/journal')->assertForbidden();

        Sanctum::actingAs($this->producteur('p2@test.tg'));
        $this->getJson('/api/admin/journal')->assertForbidden();
    }

    // ---------- Notifications ----------

    public function test_notifications_isolees_et_tout_lire(): void
    {
        $a = $this->acheteur();
        $b = $this->acheteur('b@test.tg');
        Notification::create(['utilisateur_id' => $a->id, 'type' => 't', 'message' => 'm1', 'lu' => false]);
        Notification::create(['utilisateur_id' => $a->id, 'type' => 't', 'message' => 'm2', 'lu' => true]);
        Notification::create(['utilisateur_id' => $b->id, 'type' => 't', 'message' => 'mb', 'lu' => false]);

        Sanctum::actingAs($a);
        $this->getJson('/api/notifications')->assertOk()->assertJsonCount(2, 'data');
        // Non lue d'abord.
        $this->assertSame('m1', $this->getJson('/api/notifications')->json('data.0.message'));
        $nid = Notification::where('utilisateur_id', $a->id)->where('lu', false)->first()->id;
        $this->patchJson("/api/notifications/{$nid}/lue")->assertOk();
        // Notification de B invisible pour A → 404.
        $nidB = Notification::where('utilisateur_id', $b->id)->first()->id;
        $this->patchJson("/api/notifications/{$nidB}/lue")->assertNotFound();
        $this->patchJson('/api/notifications/tout-lire')->assertOk();
        $this->assertSame(0, Notification::where('utilisateur_id', $a->id)->where('lu', false)->count());
        // B intact.
        $this->assertSame(1, Notification::where('utilisateur_id', $b->id)->where('lu', false)->count());
    }

    // ---------- Indicateurs ----------

    public function test_indicateurs_admin_et_statistiques_producteur(): void
    {
        $producteur = $this->producteur();
        $acheteur = $this->acheteur();
        $annonce = $this->annonceDe($producteur, 50);
        $commande = $this->commandeTerminee($acheteur, $producteur);
        $commande->annonce_id = $annonce->id;
        $commande->save();
        Avis::create(['commande_id' => $commande->id, 'auteur_id' => $acheteur->id, 'destinataire_id' => $producteur->id, 'note' => 5, 'masque' => false]);

        Sanctum::actingAs($this->admin());
        $ind = $this->getJson('/api/admin/indicateurs')->assertOk()->json();
        $this->assertSame(3, $ind['comptes']['total']);
        $this->assertSame(2, $ind['annonces_actives']); // annonce du helper + annonce dédiée
        $this->assertSame(0, $ind['avis_masques']);
        $this->assertArrayHasKey('terminee', $ind['commandes_par_statut']);

        Sanctum::actingAs($producteur);
        $stats = $this->getJson('/api/producteur/statistiques')->assertOk()->json();
        $this->assertSame(2, $stats['annonces_actives']);
        $this->assertSame(5, $stats['note_moyenne']);
        $this->assertSame(1, $stats['nombre_avis']);
    }
}

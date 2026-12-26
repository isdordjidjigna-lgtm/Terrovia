<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Vérifications de l'étape S0 : route /api/ping et présence des 12 tables.
 */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_ping_repond_ok(): void
    {
        $response = $this->getJson('/api/ping');

        $response->assertOk()
            ->assertJson(['statut' => 'ok']);
    }

    public function test_les_12_tables_existent_apres_migration(): void
    {
        $tables = [
            'utilisateur',
            'profil_producteur',
            'categorie',
            'annonce',
            'besoin',
            'proposition',
            'commande',
            'historique_commande',
            'avis',
            'signalement',
            'journal_action',
            'notification',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "La table « {$table} » est introuvable après migration."
            );
        }
    }
}

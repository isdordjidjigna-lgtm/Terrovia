<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Vérifie qu'avec APP_DEBUG=false, les erreurs API ne fuitent ni trace,
 * ni chemin de fichier, ni requête SQL (ENF-05).
 */
class ErreursSansTraceTest extends TestCase
{
    use RefreshDatabase;

    public function test_erreur_500_sans_trace_ni_chemin_ni_sql(): void
    {
        config(['app.debug' => false]);

        // Route jetable qui lève une exception (simule une erreur serveur).
        Route::get('/api/_test_erreur', function () {
            throw new \RuntimeException('Erreur interne de test');
        });

        $reponse = $this->getJson('/api/_test_erreur');

        $reponse->assertStatus(500);

        $contenu = $reponse->getContent();
        $this->assertStringNotContainsString('Terrovia', $contenu);
        $this->assertStringNotContainsString('.php', $contenu);
        $this->assertStringNotContainsString('SQLSTATE', $contenu);
        $this->assertStringNotContainsString('SELECT', $contenu);
        $this->assertArrayNotHasKey('trace', $reponse->json());
        $this->assertArrayNotHasKey('exception', $reponse->json());
        $this->assertArrayNotHasKey('file', $reponse->json());
    }

    public function test_404_sans_trace_ni_chemin(): void
    {
        config(['app.debug' => false]);

        $reponse = $this->getJson('/api/page-inexistante');

        $reponse->assertNotFound();

        $contenu = $reponse->getContent();
        $this->assertStringNotContainsString('Terrovia', $contenu);
        $this->assertStringNotContainsString('.php', $contenu);
        $this->assertArrayNotHasKey('trace', $reponse->json());
    }
}

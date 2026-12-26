<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Mots de passe courants refusés à l'inscription (ENF-xx : politique
     * de mot de passe). Liste locale : la vérification `uncompromised`
     * de Laravel exige Internet, indisponible dans cet environnement.
     */
    public const MOTS_DE_PASSE_COURANTS = [
        'password', 'motdepasse', 'motdepasse123', '12345678', '123456789',
        'azerty123', 'qwerty123', 'azertyuiop', 'soleil123', 'terrovia',
        'terrovia2026', 'admin123', 'acheteur123', 'producteur123', 'bonjour123',
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Limitation de débit globale : 60 requêtes/minute par utilisateur
        // (ou IP si non authentifié). connexion/inscription gardent 6/min.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}

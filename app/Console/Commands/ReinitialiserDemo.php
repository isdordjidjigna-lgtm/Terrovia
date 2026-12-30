<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * Réinitialise la base de démonstration : migrate:fresh + DemoSeeder.
 * Refuse de tourner en production.
 */
class ReinitialiserDemo extends Command
{
    protected $signature = 'terrovia:reinitialiser-demo {--force : Ne pas demander de confirmation}';

    protected $description = 'Vide la base, relance les migrations et le DemoSeeder (démo uniquement)';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Cette commande est interdite en production (APP_ENV=production).');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Toutes les données seront supprimées. Continuer ?')) {
            $this->info('Annulé.');

            return self::SUCCESS;
        }

        $this->info('Migration fraîche…');
        Artisan::call('migrate:fresh', ['--force' => true]);
        $this->line(Artisan::output());

        $this->info('Seed DemoSeeder…');
        Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
        $this->line(Artisan::output());

        $this->info('Base de démonstration réinitialisée.');

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Besoin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Expire les besoins ouverts dont la date limite est dépassée (S4).
 * Planifié chaque heure via le scheduler (routes/console.php).
 *
 * Les propositions encore en attente deviennent non_retenue et
 * l'acheteur est notifié une seule fois (le statut n'est plus "ouvert").
 */
class ExpirerBesoins extends Command
{
    protected $signature = 'besoins:expirer';

    protected $description = 'Passe en "expire" les besoins ouverts dont la date limite est dépassée';

    public function handle(): int
    {
        $besoins = Besoin::where('statut', 'ouvert')
            ->whereDate('date_expiration', '<', now()->toDateString())
            ->get();

        foreach ($besoins as $besoin) {
            DB::transaction(function () use ($besoin) {
                $besoin->update(['statut' => 'expire']);
                $besoin->propositions()->where('statut', 'en_attente')->update(['statut' => 'non_retenue']);

                \App\Models\Notification::create([
                    'utilisateur_id' => $besoin->acheteur_id,
                    'type' => 'besoin_expire',
                    'message' => "Votre besoin « {$besoin->produit} » a expiré sans proposition retenue.",
                    'lu' => false,
                ]);
            });
        }

        $this->info("{$besoins->count()} besoin(s) expiré(s).");

        return self::SUCCESS;
    }
}

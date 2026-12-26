<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Commandes issues des demandes des acheteurs sur les annonces.
     */
    public function up(): void
    {
        Schema::create('commande', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('acheteur_id')->constrained('utilisateur');
            $table->foreignId('annonce_id')->constrained('annonce');
            $table->foreignId('proposition_id')->nullable()->unique()->constrained('proposition');
            $table->decimal('quantite', 10, 2);
            $table->decimal('prix_convenu', 12, 2)->nullable();
            $table->decimal('montant_indicatif', 14, 2);
            $table->enum('statut', ['en_attente', 'acceptee', 'refusee', 'annulee', 'terminee'])->default('en_attente');
            $table->text('motif')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('terminated_at')->nullable();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `commande` ADD CONSTRAINT `commande_quantite_check` CHECK (`quantite` > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('commande');
    }
};

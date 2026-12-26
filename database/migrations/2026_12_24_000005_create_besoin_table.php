<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Besoins d'achat publiés par les acheteurs.
     */
    public function up(): void
    {
        Schema::create('besoin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acheteur_id')->constrained('utilisateur');
            $table->foreignId('categorie_id')->constrained('categorie');
            $table->string('produit', 120);
            $table->text('description')->nullable();
            $table->decimal('quantite', 10, 2);
            $table->string('unite', 20);
            $table->string('lieu_livraison', 120);
            $table->date('date_souhaitee');
            $table->decimal('budget_indicatif', 12, 2)->nullable();
            $table->date('date_expiration');
            // 'annule' ajouté en S4 : le script SQL ne prévoyait pas d'annulation
            // de besoin alors que l'API l'expose (écart documenté).
            $table->enum('statut', ['ouvert', 'pourvu', 'expire', 'annule'])->default('ouvert');
            $table->timestamp('created_at')->useCurrent();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `besoin` ADD CONSTRAINT `besoin_quantite_check` CHECK (`quantite` > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('besoin');
    }
};

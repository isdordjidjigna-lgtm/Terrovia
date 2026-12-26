<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Propositions faites par les producteurs sur un besoin d'achat.
     * Contrainte UNIQUE (besoin_id, producteur_id) du script SQL.
     */
    public function up(): void
    {
        Schema::create('proposition', function (Blueprint $table) {
            $table->id();
            $table->foreignId('besoin_id')->constrained('besoin');
            $table->foreignId('producteur_id')->constrained('utilisateur');
            $table->foreignId('annonce_id')->nullable()->constrained('annonce');
            $table->decimal('quantite', 10, 2);
            $table->decimal('prix_unitaire', 12, 2);
            $table->text('message')->nullable();
            $table->enum('statut', ['en_attente', 'retenue', 'non_retenue'])->default('en_attente');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['besoin_id', 'producteur_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `proposition` ADD CONSTRAINT `proposition_quantite_check` CHECK (`quantite` > 0)');
            DB::statement('ALTER TABLE `proposition` ADD CONSTRAINT `proposition_prix_check` CHECK (`prix_unitaire` > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('proposition');
    }
};

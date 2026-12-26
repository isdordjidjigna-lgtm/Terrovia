<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Signalements d'une annonce OU d'un compte (exactement une cible,
     * voir la contrainte CHECK XOR du script SQL).
     */
    public function up(): void
    {
        Schema::create('signalement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auteur_id')->constrained('utilisateur');
            $table->foreignId('annonce_id')->nullable()->constrained('annonce');
            $table->foreignId('compte_vise_id')->nullable()->constrained('utilisateur');
            $table->string('motif', 80);
            $table->text('description')->nullable();
            $table->enum('statut', ['ouvert', 'en_cours', 'traite', 'rejete'])->default('ouvert');
            $table->text('decision_motif')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `signalement` ADD CONSTRAINT `signalement_cible_check` CHECK ((`annonce_id` IS NULL) <> (`compte_vise_id` IS NULL))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('signalement');
    }
};

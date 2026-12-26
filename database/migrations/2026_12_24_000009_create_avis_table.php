<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Avis liés à une commande terminée.
     * Contrainte UNIQUE (commande_id, auteur_id) du script SQL.
     */
    public function up(): void
    {
        Schema::create('avis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained('commande');
            $table->foreignId('auteur_id')->constrained('utilisateur');
            $table->foreignId('destinataire_id')->constrained('utilisateur');
            $table->tinyInteger('note');
            $table->text('commentaire')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['commande_id', 'auteur_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `avis` ADD CONSTRAINT `avis_note_check` CHECK (`note` BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('avis');
    }
};

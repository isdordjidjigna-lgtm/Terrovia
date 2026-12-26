<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Journal des actions sensibles effectuées par les administrateurs (ENF-11).
     * cible_id est volontairement sans clé étrangère : la cible est polymorphe
     * (colonne cible_type du script SQL).
     */
    public function up(): void
    {
        Schema::create('journal_action', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('utilisateur');
            $table->string('action', 60);
            $table->enum('cible_type', ['utilisateur', 'annonce', 'signalement', 'commande', 'avis']);
            $table->unsignedBigInteger('cible_id');
            $table->text('motif');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_action');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historique des changements de statut des commandes (RG08).
     */
    public function up(): void
    {
        Schema::create('historique_commande', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_id')->constrained('commande');
            $table->string('ancien_statut', 20);
            $table->string('nouveau_statut', 20);
            $table->text('motif')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historique_commande');
    }
};

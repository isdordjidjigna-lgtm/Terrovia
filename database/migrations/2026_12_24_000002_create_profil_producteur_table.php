<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Profil complémentaire des producteurs (1-1 avec utilisateur).
     * Le script SQL ne prévoit aucune colonne de date sur cette table.
     */
    public function up(): void
    {
        Schema::create('profil_producteur', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utilisateur_id')->unique()->constrained('utilisateur')->cascadeOnDelete();
            $table->string('localite', 80);
            $table->string('region', 40);
            $table->text('description')->nullable();
            $table->string('types_produits', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profil_producteur');
    }
};

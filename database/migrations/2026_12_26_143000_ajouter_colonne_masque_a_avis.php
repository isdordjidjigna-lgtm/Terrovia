<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La table `avis` du script SQL n'a pas de colonne de modération alors que
 * l'API expose masquer/afficher (S5). On ajoute `masque` (booléen).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('avis', function (Blueprint $table) {
            $table->boolean('masque')->default(false)->after('commentaire');
        });
    }

    public function down(): void
    {
        Schema::table('avis', function (Blueprint $table) {
            $table->dropColumn('masque');
        });
    }
};

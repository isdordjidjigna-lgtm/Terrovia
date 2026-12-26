<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Table des comptes utilisateurs (producteurs, acheteurs, admins).
     */
    public function up(): void
    {
        Schema::create('utilisateur', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 120);
            $table->string('telephone', 20)->nullable()->unique();
            $table->string('email', 150)->nullable()->unique();
            $table->string('mot_de_passe', 255);
            $table->enum('role', ['producteur', 'acheteur', 'admin']);
            $table->enum('type_acheteur', ['particulier', 'restaurant', 'grossiste', 'cooperative'])->nullable();
            $table->string('ville', 80);
            $table->string('region', 40);
            $table->string('adresse', 255)->nullable();
            $table->enum('statut', ['actif', 'suspendu'])->default('actif');
            $table->timestamp('created_at')->useCurrent();
        });

        // Contrainte CHECK du script SQL (appliquée uniquement sur MySQL :
        // SQLite, utilisé pour les tests, ne supporte pas ALTER TABLE ADD CONSTRAINT).
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `utilisateur` ADD CONSTRAINT `utilisateur_contact_check` CHECK (`telephone` IS NOT NULL OR `email` IS NOT NULL)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('utilisateur');
    }
};

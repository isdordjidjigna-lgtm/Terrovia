<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Annonces de produits agricoles publiées par les producteurs.
     */
    public function up(): void
    {
        Schema::create('annonce', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producteur_id')->constrained('utilisateur');
            $table->foreignId('categorie_id')->constrained('categorie');
            $table->string('titre', 150);
            $table->text('description');
            $table->decimal('quantite_disponible', 10, 2);
            $table->string('unite', 20);
            $table->decimal('prix_unitaire', 12, 2);
            $table->decimal('quantite_min', 10, 2)->default(1);
            $table->string('localite', 80);
            $table->string('region', 40);
            $table->date('date_disponibilite');
            $table->string('photo', 255)->nullable();
            $table->enum('statut', ['active', 'epuisee', 'retiree', 'masquee'])->default('active');
            $table->timestamps();

            $table->index(['statut', 'region', 'categorie_id'], 'idx_annonce_recherche');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `annonce` ADD CONSTRAINT `annonce_quantite_check` CHECK (`quantite_disponible` >= 0)');
            DB::statement('ALTER TABLE `annonce` ADD CONSTRAINT `annonce_prix_check` CHECK (`prix_unitaire` > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('annonce');
    }
};

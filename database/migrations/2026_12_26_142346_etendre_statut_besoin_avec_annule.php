<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Le script SQL prévoit ENUM('ouvert','pourvu','expire') pour besoin.statut,
 * sans état "annulé" alors que l'API expose PATCH /api/besoins/{id}/annuler.
 * On étend l'ENUM avec 'annule' (MySQL uniquement ; SQLite stocke en varchar).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE besoin MODIFY statut ENUM('ouvert','pourvu','expire','annule') NOT NULL DEFAULT 'ouvert'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE besoin MODIFY statut ENUM('ouvert','pourvu','expire') NOT NULL DEFAULT 'ouvert'");
        }
    }
};

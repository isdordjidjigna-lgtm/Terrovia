<?php

use App\Http\Controllers\Admin\UtilisateurController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes API Terrovia
|--------------------------------------------------------------------------
|
| Étape S1 : comptes, rôles et authentification (Sanctum).
|
*/

// --- Routes publiques (avec limitation de débit : 6 tentatives/minute) ---
Route::middleware('throttle:6,1')->group(function () {
    Route::post('/inscription', [AuthController::class, 'inscription']);
    Route::post('/connexion', [AuthController::class, 'connexion']);
});

// --- Routes authentifiées (jeton Sanctum + compte non suspendu) ---
Route::middleware(['auth:sanctum', 'compte.actif'])->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'deconnexion']);
    Route::get('/moi', [ProfilController::class, 'moi']);
    Route::put('/moi', [ProfilController::class, 'mettreAJour']);
});

// --- Routes de test par rôle ---
Route::middleware(['auth:sanctum', 'compte.actif', 'role:producteur'])->group(function () {
    Route::get('/producteur/ping', fn () => response()->json(['role' => 'producteur', 'statut' => 'ok']));
});

Route::middleware(['auth:sanctum', 'compte.actif', 'role:acheteur'])->group(function () {
    Route::get('/acheteur/ping', fn () => response()->json(['role' => 'acheteur', 'statut' => 'ok']));
});

Route::middleware(['auth:sanctum', 'compte.actif', 'role:admin'])->group(function () {
    Route::get('/admin/ping', fn () => response()->json(['role' => 'admin', 'statut' => 'ok']));

    // Administration des comptes.
    Route::get('/admin/utilisateurs', [UtilisateurController::class, 'index']);
    Route::patch('/admin/utilisateurs/{id}/suspendre', [UtilisateurController::class, 'suspendre']);
    Route::patch('/admin/utilisateurs/{id}/reactiver', [UtilisateurController::class, 'reactiver']);
});

// --- Route de vérification (étape S0, conservée) ---
Route::get('/ping', fn () => response()->json(['statut' => 'ok']));

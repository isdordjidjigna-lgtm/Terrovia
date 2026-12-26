<?php

use App\Http\Controllers\Admin\AnnonceController as AdminAnnonceController;
use App\Http\Controllers\Admin\CommandeController as AdminCommandeController;
use App\Http\Controllers\Admin\UtilisateurController;
use App\Http\Controllers\AnnonceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes API Terrovia
|--------------------------------------------------------------------------
|
| S1 : comptes, rôles, authentification (Sanctum).
| S2 : annonces et catalogue public.
| S3 : commandes et gestion du stock (transactions + verrou).
|
*/

// --- Routes publiques (avec limitation de débit : 6 tentatives/minute) ---
Route::middleware('throttle:6,1')->group(function () {
    Route::post('/inscription', [AuthController::class, 'inscription']);
    Route::post('/connexion', [AuthController::class, 'connexion']);
});

// --- Catalogue public (sans jeton) ---
Route::get('/categories', [CatalogueController::class, 'categories']);
Route::get('/annonces', [CatalogueController::class, 'index']);
Route::get('/annonces/{annonce}', [CatalogueController::class, 'show']);

// --- Routes authentifiées (jeton Sanctum + compte non suspendu) ---
Route::middleware(['auth:sanctum', 'compte.actif'])->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'deconnexion']);
    Route::get('/moi', [ProfilController::class, 'moi']);
    Route::put('/moi', [ProfilController::class, 'mettreAJour']);
});

// --- Commandes : consultation et annulation par les parties concernées ---
Route::middleware(['auth:sanctum', 'compte.actif'])->group(function () {
    Route::get('/commandes/{commande}', [CommandeController::class, 'show']);
    Route::patch('/commandes/{commande}/annuler', [CommandeController::class, 'annuler']);
});

// --- Espace producteur ---
Route::middleware(['auth:sanctum', 'compte.actif', 'role:producteur'])->group(function () {
    Route::get('/producteur/ping', fn () => response()->json(['role' => 'producteur', 'statut' => 'ok']));

    Route::post('/annonces', [AnnonceController::class, 'store']);
    Route::get('/mes-annonces', [AnnonceController::class, 'mes']);
    Route::put('/annonces/{annonce}', [AnnonceController::class, 'update']);
    Route::patch('/annonces/{annonce}/quantite', [AnnonceController::class, 'quantite']);
    Route::delete('/annonces/{annonce}', [AnnonceController::class, 'destroy']);
    Route::post('/annonces/{annonce}/photo', [AnnonceController::class, 'photo']);

    // Commandes reçues sur ses annonces.
    Route::get('/producteur/commandes', [CommandeController::class, 'commandesProducteur']);
    Route::patch('/commandes/{commande}/accepter', [CommandeController::class, 'accepter']);
    Route::patch('/commandes/{commande}/refuser', [CommandeController::class, 'refuser']);
});

// --- Espace acheteur ---
Route::middleware(['auth:sanctum', 'compte.actif', 'role:acheteur'])->group(function () {
    Route::get('/acheteur/ping', fn () => response()->json(['role' => 'acheteur', 'statut' => 'ok']));

    // Demandes de commande sur les annonces.
    Route::post('/commandes', [CommandeController::class, 'store']);
    Route::get('/acheteur/commandes', [CommandeController::class, 'mesCommandes']);
    Route::patch('/commandes/{commande}/confirmer-reception', [CommandeController::class, 'confirmerReception']);
});

// --- Administration ---
Route::middleware(['auth:sanctum', 'compte.actif', 'role:admin'])->group(function () {
    Route::get('/admin/ping', fn () => response()->json(['role' => 'admin', 'statut' => 'ok']));

    // Comptes utilisateurs.
    Route::get('/admin/utilisateurs', [UtilisateurController::class, 'index']);
    Route::patch('/admin/utilisateurs/{id}/suspendre', [UtilisateurController::class, 'suspendre']);
    Route::patch('/admin/utilisateurs/{id}/reactiver', [UtilisateurController::class, 'reactiver']);

    // Modération des annonces.
    Route::get('/admin/annonces', [AdminAnnonceController::class, 'index']);
    Route::patch('/admin/annonces/{annonce}/masquer', [AdminAnnonceController::class, 'masquer']);
    Route::patch('/admin/annonces/{annonce}/afficher', [AdminAnnonceController::class, 'afficher']);
    Route::delete('/admin/annonces/{annonce}', [AdminAnnonceController::class, 'destroy']);

    // Consultation des commandes (lecture seule).
    Route::get('/admin/commandes', [AdminCommandeController::class, 'index']);
});

// --- Route de vérification (étape S0, conservée) ---
Route::get('/ping', fn () => response()->json(['statut' => 'ok']));

<?php

use App\Http\Controllers\Admin\AnnonceController as AdminAnnonceController;
use App\Http\Controllers\Admin\AvisController as AdminAvisController;
use App\Http\Controllers\Admin\BesoinController as AdminBesoinController;
use App\Http\Controllers\Admin\CommandeController as AdminCommandeController;
use App\Http\Controllers\Admin\IndicateursController;
use App\Http\Controllers\Admin\JournalController;
use App\Http\Controllers\Admin\SignalementController as AdminSignalementController;
use App\Http\Controllers\Admin\UtilisateurController;
use App\Http\Controllers\AnnonceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvisController;
use App\Http\Controllers\BesoinController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\PropositionController;
use App\Http\Controllers\SignalementController;
use App\Http\Controllers\StatistiquesController;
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
Route::get('/producteurs/{producteur}/avis', [AvisController::class, 'avisProducteur']);

// --- Routes authentifiées (jeton Sanctum + compte non suspendu) ---
Route::middleware(['auth:sanctum', 'compte.actif'])->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'deconnexion']);
    Route::get('/moi', [ProfilController::class, 'moi']);
    Route::put('/moi', [ProfilController::class, 'mettreAJour']);

    // Notifications personnelles.
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/lue', [NotificationController::class, 'marquerLue']);
    Route::patch('/notifications/tout-lire', [NotificationController::class, 'toutLire']);

    // Signalements (tout utilisateur authentifié).
    Route::post('/signalements', [SignalementController::class, 'store']);
    Route::get('/mes-signalements', [SignalementController::class, 'mes']);

    // Avis après commande terminée.
    Route::post('/commandes/{commande}/avis', [AvisController::class, 'store']);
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

    // Besoins d'achat ouverts et propositions.
    Route::get('/besoins', [BesoinController::class, 'index']);
    Route::get('/besoins/{besoin}', [BesoinController::class, 'show']);
    Route::post('/besoins/{besoin}/propositions', [BesoinController::class, 'proposer']);
    Route::get('/producteur/propositions', [BesoinController::class, 'mesPropositions']);
    Route::patch('/propositions/{proposition}/retirer', [PropositionController::class, 'retirer']);
    Route::get('/producteur/statistiques', [StatistiquesController::class, 'producteur']);
});

// --- Espace acheteur ---
Route::middleware(['auth:sanctum', 'compte.actif', 'role:acheteur'])->group(function () {
    Route::get('/acheteur/ping', fn () => response()->json(['role' => 'acheteur', 'statut' => 'ok']));

    // Demandes de commande sur les annonces.
    Route::post('/commandes', [CommandeController::class, 'store']);
    Route::get('/acheteur/commandes', [CommandeController::class, 'mesCommandes']);
    Route::patch('/commandes/{commande}/confirmer-reception', [CommandeController::class, 'confirmerReception']);

    // Besoins d'achat et suivi des propositions.
    Route::post('/besoins', [BesoinController::class, 'store']);
    Route::get('/acheteur/besoins', [BesoinController::class, 'mesBesoins']);
    Route::patch('/besoins/{besoin}/annuler', [BesoinController::class, 'annuler']);
    Route::get('/besoins/{besoin}/propositions', [BesoinController::class, 'propositions']);
    Route::patch('/propositions/{proposition}/retenir', [PropositionController::class, 'retenir']);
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
    Route::get('/admin/annonces/{annonce}', [AdminAnnonceController::class, 'show']);
    Route::patch('/admin/annonces/{annonce}/masquer', [AdminAnnonceController::class, 'masquer']);
    Route::patch('/admin/annonces/{annonce}/afficher', [AdminAnnonceController::class, 'afficher']);
    Route::delete('/admin/annonces/{annonce}', [AdminAnnonceController::class, 'destroy']);

    // Consultation des commandes (lecture seule).
    Route::get('/admin/commandes', [AdminCommandeController::class, 'index']);

    // Consultation des besoins (lecture seule).
    Route::get('/admin/besoins', [AdminBesoinController::class, 'index']);

    // Modération des avis et signalements, journal, indicateurs.
    Route::get('/admin/avis', [AdminAvisController::class, 'index']);
    Route::patch('/admin/avis/{avis}/masquer', [AdminAvisController::class, 'masquer']);
    Route::patch('/admin/avis/{avis}/afficher', [AdminAvisController::class, 'afficher']);
    Route::get('/admin/signalements', [AdminSignalementController::class, 'index']);
    Route::patch('/admin/signalements/{signalement}', [AdminSignalementController::class, 'traiter']);
    Route::get('/admin/journal', [JournalController::class, 'index']);
    Route::get('/admin/indicateurs', [IndicateursController::class, 'index']);
});

// --- Route de vérification (étape S0, conservée) ---
Route::get('/ping', fn () => response()->json(['statut' => 'ok']));

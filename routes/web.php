<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\PageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes web Terrovia — front Blade (même domaine que l'API)
|--------------------------------------------------------------------------
*/

Route::get('/', [PageController::class, 'accueil'])->name('accueil');
Route::get('/catalogue', [PageController::class, 'catalogue'])->name('catalogue');
Route::get('/annonces/{annonce}', [PageController::class, 'annonce'])->name('annonce');
Route::get('/producteurs/{utilisateur}', [PageController::class, 'producteur'])->name('producteur');

Route::get('/connexion', [PageController::class, 'connexion'])->name('connexion');
Route::post('/connexion', [AuthController::class, 'connexion'])->middleware('throttle:6,1');
Route::get('/inscription', [PageController::class, 'inscription'])->name('inscription');
Route::post('/inscription', [AuthController::class, 'inscription'])->middleware('throttle:6,1');

Route::middleware('auth')->group(function () {
    Route::get('/profil', [PageController::class, 'profil'])->name('profil');
    Route::post('/deconnexion', [AuthController::class, 'deconnexion'])->name('deconnexion');
    Route::get('/notifications', [PageController::class, 'notifications'])->name('notifications');
    Route::get('/commandes/{commande}', [PageController::class, 'commande'])->name('commande');
    Route::get('/espace', [PageController::class, 'espace'])->name('espace');
});

// --- Administration (maquettes 17-20, 32-35, M-admin) ---
Route::middleware(['auth', 'role.web:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [PageController::class, 'adminTableauDeBord'])->name('tableau-de-bord');
    Route::get('/utilisateurs', [PageController::class, 'adminUtilisateurs'])->name('utilisateurs');
    Route::get('/annonces', [PageController::class, 'adminAnnonces'])->name('annonces');
    Route::get('/annonces/{annonce}', [PageController::class, 'adminAnnonce'])->name('annonce');
    Route::get('/moderation', [PageController::class, 'adminModeration'])->name('moderation');
    Route::get('/commandes', [PageController::class, 'adminCommandes'])->name('commandes');
    Route::get('/commandes/{commande}', [PageController::class, 'adminCommande'])->name('commande');
    Route::get('/journal', [PageController::class, 'adminJournal'])->name('journal');
    Route::get('/stocks', [PageController::class, 'adminStocks'])->name('stocks');
});

// --- Espace acheteur (maquettes 11, 13-16, 26-31) ---
Route::middleware(['auth', 'role.web:acheteur'])->group(function () {
    Route::get('/espace/acheteur', [PageController::class, 'espaceAcheteur'])->name('espace.acheteur');
    Route::get('/mes-commandes', [PageController::class, 'mesCommandes'])->name('mes-commandes');
    Route::get('/commande/nouvelle/{annonce}', [PageController::class, 'commandeNouvelle'])->name('commande.nouvelle');
    Route::get('/mes-besoins', [PageController::class, 'mesBesoins'])->name('mes-besoins');
    Route::get('/besoins/{besoin}/propositions', [PageController::class, 'besoinPropositions'])->name('besoin.propositions');
});

// --- Espace producteur (maquettes 08-10, 21-25) ---
Route::middleware(['auth', 'role.web:producteur'])->group(function () {
    Route::get('/espace/producteur', [PageController::class, 'espaceProducteur'])->name('espace.producteur');
    Route::get('/mes-annonces', [PageController::class, 'mesAnnonces'])->name('mes-annonces');
    Route::get('/mes-annonces/nouvelle', fn () => app(\App\Http\Controllers\Web\PageController::class)->annonceForm())->name('annonce.nouvelle');
    Route::get('/mes-annonces/{annonce}/modifier', [PageController::class, 'annonceForm'])->name('annonce.modifier');
    Route::get('/demandes', [PageController::class, 'demandes'])->name('demandes');
    Route::get('/besoins-achat', [PageController::class, 'besoinsAchat'])->name('besoins-achat');
    Route::get('/besoins-achat/{besoin}', [PageController::class, 'besoinAchat'])->name('besoin-achat');
    Route::get('/mes-propositions', [PageController::class, 'mesPropositions'])->name('mes-propositions');
});

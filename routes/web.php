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
});

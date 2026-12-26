<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes API Terrovia
|--------------------------------------------------------------------------
|
| Point de vérification de l'API (étape S0).
| Les routes métier (authentification, annonces, commandes...) seront
| ajoutées à l'étape S1.
|
*/

Route::get('/ping', function () {
    return response()->json(['statut' => 'ok']);
});

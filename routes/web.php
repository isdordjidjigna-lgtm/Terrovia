<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes web Terrovia
|--------------------------------------------------------------------------
|
| Terrovia est une API REST : pas d'interface front en V1.
| Seule une route d'information est exposée sur le domaine web.
|
*/

Route::get('/', function () {
    return response()->json([
        'application' => 'Terrovia API',
        'version' => '1.0',
    ]);
});

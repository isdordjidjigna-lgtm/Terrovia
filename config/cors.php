<?php

return [

    /*
    |--------------------------------------------------------------------------
    | CORS — Terrovia API
    |--------------------------------------------------------------------------
    |
    | Seule l'origine du front (variable FRONTEND_URL) est autorisée.
    | Ne jamais mettre "*" avec des jetons d'authentification.
    |
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:3000')],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Authorization', 'Accept', 'X-Requested-With'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];

<?php

return [
    'theme'       => 'default',
'type' => 'static',
'static' => [
    'output_path' => 'public/docs',
],
    'title'       => 'Louwass API',
    'description' => 'API REST plateforme immobilière Louwass — Dakar, Sénégal. 120+ routes, 19 modules.',
    'base_url'    => env('APP_URL', 'http://localhost:8000'),

    'routes' => [
        [
            'match' => [
                'prefixes' => ['api/v1/*'],
                'domains'  => ['*'],
            ],
            'include' => [],
            'exclude' => [],
            'apply'   => [
                'headers' => [
                    'Accept'       => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'response_calls' => [
                    'methods' => [],
                ],
            ],
        ],
    ],

    'auth' => [
        'enabled'     => true,
        'default'     => true,
        'in'          => 'bearer',
        'name'        => 'Authorization',
        'use_value'   => env('SCRIBE_AUTH_KEY', ''),
        'placeholder' => '{TOKEN}',
        'extra_info'  => 'Obtenez votre token via POST /api/v1/auth/login',
    ],

    'intro_text' => <<<INTRO
Bienvenue sur la documentation de l'API Louwass.

## Authentification
L'API utilise des tokens Bearer via Laravel Sanctum.
Connectez-vous via `POST /api/v1/auth/login` pour obtenir votre token.
Incluez-le dans vos requêtes : `Authorization: Bearer {token}`

## Format des réponses
```json
{
  "success": true,
  "message": "...",
  "data": {}
}
```
INTRO,

    'example_languages' => ['bash', 'javascript', 'php'],

    'postman' => [
        'enabled'   => true,
        'overrides' => [
            'info.description' => 'Collection Postman — Louwass API',
        ],
    ],

    'openapi' => [
        'enabled'   => true,
        'overrides' => [],
    ],

    'groups' => [
        'default' => 'Général',
        'order'   => [
            'Auth & Compte',
            'Annonces',
            'Photos',
            'Favoris',
            'Visites',
            'Messagerie',
            'Dashboard',
            'Recherche',
            'Notifications',
            'Agences',
            'Avis',
            'Signalements',
            'KYC & Badges',
            'Blog',
            'Quartiers',
            'Géolocalisation',
            'Pages légales',
            'Administration',
        ],
    ],

    'logo'         => false,
    'last_updated' => 'Mis à jour le {date:d F Y}',

    'try_it_out' => [
        'enabled'  => true,
        'base_url' => null,
        'use_csrf' => false,
    ],

    'fractal'    => ['serializer' => null],
    'routeMatcher' => \Knuckles\Scribe\Matching\RouteMatcher::class,
    'database_connections_to_transact' => [],
];

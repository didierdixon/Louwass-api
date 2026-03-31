# Introduction

API REST plateforme immobilière Louwass — Dakar, Sénégal. 120+ routes, 19 modules.

<aside>
    <strong>Base URL</strong>: <code>http://localhost:8000</code>
</aside>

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


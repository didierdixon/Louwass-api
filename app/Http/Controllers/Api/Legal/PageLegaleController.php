<?php
// app/Http/Controllers/Api/Legal/PageLegaleController.php

namespace App\Http\Controllers\Api\Legal;

use App\Http\Controllers\Controller;
use App\Models\PageLegale;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PageLegaleController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/legal
    // Lister toutes les pages légales
    public function index(): JsonResponse
    {
        $pages = PageLegale::where('actif', true)
                           ->get(['id', 'type', 'titre', 'version', 'mise_a_jour_le']);

        return $this->success(
            $pages->map(fn($p) => [
                'id'             => $p->id,
                'type'           => $p->type,
                'titre'          => $p->titre,
                'version'        => $p->version,
                'mise_a_jour_le' => $p->mise_a_jour_le?->format('d/m/Y'),
            ]),
            'Pages légales récupérées'
        );
    }

    // ── GET /api/v1/legal/{type}
    // Lire une page légale par son type
    public function show(string $type): JsonResponse
    {
        $typesValides = [
            'cgu', 'confidentialite',
            'mentions_legales', 'cookies', 'a_propos'
        ];

        if (!in_array($type, $typesValides)) {
            return $this->notFound('Page légale introuvable');
        }

        $page = PageLegale::where('type', $type)
                          ->where('actif', true)
                          ->first();

        if (!$page) {
            return $this->notFound('Page légale introuvable');
        }

        return $this->success([
            'id'             => $page->id,
            'type'           => $page->type,
            'titre'          => $page->titre,
            'contenu'        => $page->contenu,
            'version'        => $page->version,
            'mise_a_jour_le' => $page->mise_a_jour_le?->format('d/m/Y'),
        ], 'Page légale récupérée');
    }

    // ── POST /api/v1/admin/legal
    // Créer une page légale (admin)
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'type'    => ['required', 'in:cgu,confidentialite,mentions_legales,cookies,a_propos',
                         'unique:pages_legales,type'],
            'titre'   => ['required', 'string', 'max:255'],
            'contenu' => ['required', 'string'],
            'version' => ['nullable', 'string', 'max:10'],
        ]);

        $page = PageLegale::create([
            ...$request->all(),
            'mise_a_jour_le' => now(),
            'actif'          => true,
        ]);

        return $this->created([
            'id'    => $page->id,
            'type'  => $page->type,
            'titre' => $page->titre,
        ], 'Page légale créée avec succès');
    }

    // ── PUT /api/v1/admin/legal/{id}
    // Modifier une page légale (admin)
    public function update(Request $request, int $id): JsonResponse
    {
        $page = PageLegale::find($id);

        if (!$page) {
            return $this->notFound('Page légale introuvable');
        }

        $request->validate([
            'titre'   => ['sometimes', 'string', 'max:255'],
            'contenu' => ['sometimes', 'string'],
            'version' => ['nullable', 'string', 'max:10'],
            'actif'   => ['boolean'],
        ]);

        $page->update([
            ...$request->all(),
            'mise_a_jour_le' => now(),
            // Incrémenter la version automatiquement
            'version' => $request->version ?? $this->incrementVersion($page->version),
        ]);

        return $this->success([
            'id'             => $page->id,
            'type'           => $page->type,
            'titre'          => $page->titre,
            'version'        => $page->version,
            'mise_a_jour_le' => $page->mise_a_jour_le?->format('d/m/Y'),
        ], 'Page légale mise à jour');
    }

    // ── Incrémenter version (ex: 1.0 → 1.1)
    private function incrementVersion(string $version): string
    {
        $parts = explode('.', $version);
        $parts[1] = (int)($parts[1] ?? 0) + 1;
        return implode('.', $parts);
    }
}
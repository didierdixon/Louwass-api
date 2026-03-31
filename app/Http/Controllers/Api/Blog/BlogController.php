<?php
// app/Http/Controllers/Api/Blog/BlogController.php

namespace App\Http\Controllers\Api\Blog;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleBlogDetailResource;
use App\Http\Resources\ArticleBlogResource;
use App\Http\Resources\CategorieBlogResource;
use App\Models\ArticleBlog;
use App\Models\CategorieBlog;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BlogController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/blog/articles
    // Lister tous les articles publiés
    public function index(Request $request): JsonResponse
    {
        $articles = ArticleBlog::with(['auteur', 'categorie'])
            ->publie()
            ->when(
                $request->filled('categorie'),
                fn($q) => $q->whereHas('categorie', fn($c) =>
                    $c->where('slug', $request->categorie)
                )
            )
            ->when(
                $request->filled('q'),
                fn($q) => $q->where('titre', 'like', '%' . $request->q . '%')
                            ->orWhere('extrait', 'like', '%' . $request->q . '%')
                            ->orWhere('mots_cles', 'like', '%' . $request->q . '%')
            )
            ->orderBy('publie_le', 'desc')
            ->paginate($request->per_page ?? 10);

        return $this->paginated(
            $articles->through(fn($a) => new ArticleBlogResource($a)),
            'Articles récupérés'
        );
    }

    // ── GET /api/v1/blog/articles/{slug}
    // Lire un article par son slug
    public function show(string $slug): JsonResponse
    {
        $article = ArticleBlog::with(['auteur', 'categorie'])
                              ->where('slug', $slug)
                              ->publie()
                              ->first();

        if (!$article) {
            return $this->notFound('Article introuvable');
        }

        // Incrémenter les vues
        $article->increment('nb_vues');

        // ── Articles similaires (même catégorie)
        $similaires = ArticleBlog::with(['auteur', 'categorie'])
            ->publie()
            ->where('id', '!=', $article->id)
            ->where('categorie_id', $article->categorie_id)
            ->limit(3)
            ->get();

        return $this->success([
            'article'    => new ArticleBlogDetailResource($article),
            'similaires' => ArticleBlogResource::collection($similaires),
        ], 'Article récupéré');
    }

    // ── GET /api/v1/blog/categories
    // Lister toutes les catégories
    public function categories(): JsonResponse
    {
        $categories = CategorieBlog::where('actif', true)
                                   ->orderBy('nom')
                                   ->get();

        return $this->success(
            CategorieBlogResource::collection($categories),
            'Catégories récupérées'
        );
    }

    // ── GET /api/v1/blog/categories/{slug}
    // Articles d'une catégorie
    public function articlesByCategorie(
        string $slug,
        Request $request
    ): JsonResponse {
        $categorie = CategorieBlog::where('slug', $slug)
                                  ->where('actif', true)
                                  ->first();

        if (!$categorie) {
            return $this->notFound('Catégorie introuvable');
        }

        $articles = ArticleBlog::with(['auteur', 'categorie'])
            ->publie()
            ->where('categorie_id', $categorie->id)
            ->orderBy('publie_le', 'desc')
            ->paginate($request->per_page ?? 10);

        return $this->success([
            'categorie' => new CategorieBlogResource($categorie),
            'articles'  => $this->paginated(
                $articles->through(fn($a) => new ArticleBlogResource($a)),
                'Articles récupérés'
            )->getData(true)['data'] ?? [],
        ], 'Articles de la catégorie récupérés');
    }

    // ── POST /api/v1/admin/blog/articles
    // Créer un article (admin)
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'titre'            => ['required', 'string', 'max:255'],
            'extrait'          => ['nullable', 'string', 'max:500'],
            'contenu'          => ['required', 'string'],
            'categorie_id'     => ['nullable', 'exists:categories_blog,id'],
            'image_couverture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'meta_titre'       => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'mots_cles'        => ['nullable', 'string'],
            'statut'           => ['nullable', 'in:brouillon,publie'],
            'publie_le'        => ['nullable', 'date'],
        ]);

        // ── Upload image couverture
        $imagePath = null;
        if ($request->hasFile('image_couverture')) {
            $path      = $request->file('image_couverture')
                                 ->store('blog', 'public');
            $imagePath = Storage::url($path);
        }

        $article = ArticleBlog::create([
            ...$request->except('image_couverture'),
            'user_id'          => auth()->id(),
            'image_couverture' => $imagePath,
            'statut'           => $request->statut ?? 'brouillon',
            'publie_le'        => $request->statut === 'publie'
                                  ? ($request->publie_le ?? now())
                                  : null,
        ]);

        $article->load(['auteur', 'categorie']);

        return $this->created(
            new ArticleBlogDetailResource($article),
            'Article créé avec succès'
        );
    }

    // ── PUT /api/v1/admin/blog/articles/{id}
    // Modifier un article (admin)
    public function update(Request $request, int $id): JsonResponse
    {
        $article = ArticleBlog::find($id);

        if (!$article) {
            return $this->notFound('Article introuvable');
        }

        $request->validate([
            'titre'            => ['sometimes', 'string', 'max:255'],
            'extrait'          => ['nullable', 'string', 'max:500'],
            'contenu'          => ['sometimes', 'string'],
            'categorie_id'     => ['nullable', 'exists:categories_blog,id'],
            'image_couverture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'meta_titre'       => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'mots_cles'        => ['nullable', 'string'],
            'statut'           => ['nullable', 'in:brouillon,publie,archive'],
            'publie_le'        => ['nullable', 'date'],
        ]);

        // ── Upload nouvelle image
        if ($request->hasFile('image_couverture')) {
            // Supprimer l'ancienne
            if ($article->image_couverture) {
                Storage::disk('public')->delete(
                    str_replace('/storage/', '', $article->image_couverture)
                );
            }
            $path = $request->file('image_couverture')
                            ->store('blog', 'public');
            $article->image_couverture = Storage::url($path);
        }

        $article->update([
            ...$request->except('image_couverture'),
            'publie_le' => $request->statut === 'publie' && !$article->publie_le
                          ? now()
                          : $article->publie_le,
        ]);

        $article->load(['auteur', 'categorie']);

        return $this->success(
            new ArticleBlogDetailResource($article),
            'Article mis à jour'
        );
    }

    // ── DELETE /api/v1/admin/blog/articles/{id}
    // Supprimer un article (admin)
    public function destroy(int $id): JsonResponse
    {
        $article = ArticleBlog::find($id);

        if (!$article) {
            return $this->notFound('Article introuvable');
        }

        $article->delete();

        return $this->noContent('Article supprimé');
    }

    // ── POST /api/v1/admin/blog/categories
    // Créer une catégorie (admin)
    public function storeCategorie(Request $request): JsonResponse
    {
        $request->validate([
            'nom'         => ['required', 'string', 'max:100', 'unique:categories_blog,nom'],
            'description' => ['nullable', 'string'],
        ]);

        $categorie = CategorieBlog::create($request->all());

        return $this->created(
            new CategorieBlogResource($categorie),
            'Catégorie créée avec succès'
        );
    }
}
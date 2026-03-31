<?php
// app/Http/Middleware/SanitiseInputs.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SanitiseInputs
{
    // ── Champs à ne pas modifier
    private array $exclusions = [
        'password',
        'password_confirmation',
        'contenu',        // Blog
        'description',    // Annonces
    ];

    public function handle(Request $request, Closure $next)
    {
        $inputs = $request->except($this->exclusions);
        $inputs = $this->nettoyer($inputs);
        $request->merge($inputs);

        return $next($request);
    }

    private function nettoyer(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->nettoyer($value);
            } elseif (is_string($value)) {
                // Supprimer les balises HTML dangereuses
                $data[$key] = strip_tags(trim($value));
                // Supprimer les caractères de contrôle
                $data[$key] = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $data[$key]);
            }
        }
        return $data;
    }
}
<?php
// app/Http/Middleware/LogActivitesSuspectes.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LogActivitesSuspectes
{
    // ── Patterns suspects
    private array $patternsSuspects = [
        '/<script/i',
        '/javascript:/i',
        '/union.*select/i',
        '/drop.*table/i',
        '/insert.*into/i',
        '/delete.*from/i',
        '/\.\.\//i',         // Path traversal
        '/etc\/passwd/i',
    ];

    public function handle(Request $request, Closure $next)
    {
        // ── Vérifier les inputs
        $inputs = $request->all();
        $inputsStr = json_encode($inputs);

        foreach ($this->patternsSuspects as $pattern) {
            if (preg_match($pattern, $inputsStr)) {
                Log::warning('Activité suspecte détectée', [
                    'ip'      => $request->ip(),
                    'url'     => $request->fullUrl(),
                    'method'  => $request->method(),
                    'user_id' => auth()->id(),
                    'input'   => $inputsStr,
                    'pattern' => $pattern,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Requête invalide détectée.',
                ], 400);
            }
        }

        // ── Logger les tentatives d'accès admin non autorisées
        if (str_contains($request->path(), 'admin') && auth()->check()
            && auth()->user()->role !== 'admin') {
            Log::warning('Tentative d\'accès admin non autorisé', [
                'ip'      => $request->ip(),
                'url'     => $request->fullUrl(),
                'user_id' => auth()->id(),
                'role'    => auth()->user()->role,
            ]);
        }

        return $next($request);
    }
}
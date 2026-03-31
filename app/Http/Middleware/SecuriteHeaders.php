<?php
// app/Http/Middleware/SecuriteHeaders.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecuriteHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // ── Protection XSS
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // ── Empêcher le sniffing de type MIME
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // ── Empêcher l'affichage dans une iframe
        $response->headers->set('X-Frame-Options', 'DENY');

        // ── Politique de référence
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // ── Content Security Policy
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline';"
        );

        // ── HSTS (HTTPS uniquement en production)
        if (app()->environment('production')) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        // ── Supprimer les headers qui révèlent la techno
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        return $response;
    }
}
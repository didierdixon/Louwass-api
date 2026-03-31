<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->configurerRateLimiting();
    }

    private function configurerRateLimiting(): void
    {
        // ── API générale → 60 requêtes/minute par IP
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)
                        ->by($request->user()?->id ?: $request->ip())
                        ->response(fn() => response()->json([
                            'success' => false,
                            'message' => 'Trop de requêtes. Réessayez dans une minute.',
                        ], 429));
        });

        // ── Login → 5 tentatives/minute par IP
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)
                        ->by($request->ip())
                        ->response(fn() => response()->json([
                            'success' => false,
                            'message' => 'Trop de tentatives de connexion. Réessayez dans une minute.',
                        ], 429));
        });

        // ── Register → 3 inscriptions/heure par IP
        RateLimiter::for('register', function (Request $request) {
            return Limit::perHour(3)
                        ->by($request->ip())
                        ->response(fn() => response()->json([
                            'success' => false,
                            'message' => 'Trop d\'inscriptions depuis cette adresse IP.',
                        ], 429));
        });

        // ── Contact → 5 messages/heure par IP
        RateLimiter::for('contact', function (Request $request) {
            return Limit::perHour(5)
                        ->by($request->ip())
                        ->response(fn() => response()->json([
                            'success' => false,
                            'message' => 'Trop de messages envoyés. Réessayez plus tard.',
                        ], 429));
        });

        // ── Upload → 20 uploads/heure par user
        RateLimiter::for('upload', function (Request $request) {
            return Limit::perHour(20)
                        ->by($request->user()?->id ?: $request->ip())
                        ->response(fn() => response()->json([
                            'success' => false,
                            'message' => 'Limite d\'upload atteinte. Réessayez dans une heure.',
                        ], 429));
        });

        // ── Signalement → 10 signalements/jour par user
        RateLimiter::for('signalement', function (Request $request) {
            return Limit::perDay(10)
                        ->by($request->user()?->id ?: $request->ip())
                        ->response(fn() => response()->json([
                            'success' => false,
                            'message' => 'Limite de signalements atteinte pour aujourd\'hui.',
                        ], 429));
        });
    }
}
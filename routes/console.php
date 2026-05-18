<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Vérifier abonnements tous les jours à 8h
Schedule::command('abonnements:verifier')->dailyAt('08:00');

// Notifier abonnements expirants tous les jours à 9h
Schedule::command('abonnements:notifier-expiration')->dailyAt('09:00');

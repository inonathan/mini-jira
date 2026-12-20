<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Supprime les espaces de démonstration expirés (le service « scheduler » de la production exécute `schedule:work`).
Schedule::command('demo:purge')->everyTenMinutes()->withoutOverlapping();

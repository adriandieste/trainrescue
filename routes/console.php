<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Recordatorio de los entrenos del día siguiente. Necesita el programador de Laravel en marcha.
Schedule::command('workouts:send-reminders')
    ->dailyAt('19:00')
    ->timezone(config('app.local_timezone'))
    ->withoutOverlapping();

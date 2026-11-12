<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Alpha otomatis. Jam cutoff dicek di dalam command, bukan di jadwal.
Schedule::command('attendance:generate-alpha')->everyFifteenMinutes();

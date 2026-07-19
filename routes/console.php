<?php

use App\Console\Commands\SendTaskNotifications;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Twice daily (not every minute) — intentional cadence, see the brief's
// "Precision trade-off" note: reminders fire on the next run after their
// threshold passes, not to the exact minute. Keeps this deployable on
// hosts without a persistent cron/worker.
Schedule::command(SendTaskNotifications::class)->twiceDaily(8, 20);

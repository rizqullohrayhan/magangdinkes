<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', /** Print a framework-selected quote to the console. */ function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Record missing attendance near the end of the Jakarta workday.
Schedule::command('attendance:mark-absent')->dailyAt('23:30')->timezone('Asia/Jakarta')->withoutOverlapping();
// Apply photo retention overnight in Jakarta. Both commands avoid overlapping runs.
Schedule::command('photos:purge')->dailyAt('02:30')->timezone('Asia/Jakarta')->withoutOverlapping();
// Run the queue worker every minute, stopping when empty, with a 55-second max runtime and 3 retries per job.
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=55')->everyMinute()->withoutOverlapping();
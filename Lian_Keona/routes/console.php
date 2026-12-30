<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('loans:refresh-status')->daily();
Schedule::command('loans:send-reminders')->dailyAt('08:00');
Schedule::command('db:backup')->dailyAt('12:00');
Schedule::command('sms:refresh-status')->everyFiveMinutes()->withoutOverlapping();
/* Sends the queued SMS messages within a minute without a separate queue worker. */
Schedule::command('queue:work --stop-when-empty --max-time=300')->everyMinute()->withoutOverlapping(10)->runInBackground();

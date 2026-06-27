<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Fan out 3-day and 24-hour reminder emails. Runs hourly so each attendee lands
// in the right window; the command stamps a column to avoid double-sending.
Schedule::command('events:send-reminders')->hourly()->withoutOverlapping();

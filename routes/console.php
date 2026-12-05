<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bengkel:send-service-reminders')
    ->dailyAt('07:00')
    ->withoutOverlapping();

// Send booking reminders every hour for bookings in next 24 hours
Schedule::command('app:send-booking-reminders --hours=24')
    ->hourly()
    ->withoutOverlapping();


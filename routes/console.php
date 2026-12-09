<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
 * The hosting disables proc_open, so Schedule::command (which starts each task as its own process) fails there.
 * Each task is a closure that runs the command inside the schedule:run process instead.
 */
$task = fn (string $command) => Schedule::call(fn () => Artisan::call($command))->name($command);

// Runs daily and is idempotent per account per month, so a missed run on the 1st is caught up the next day.
$task('finance:charge-bank-admin-fees')->dailyAt('01:00');
$task('payments:send-invoices')->dailyAt('08:00');
$task('meetings:send-reminders staff-summary')->dailyAt('07:00');
$task('meetings:send-reminders day-before')->dailyAt('08:00');
$task('meetings:send-reminders hour-before')->everyMinute()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

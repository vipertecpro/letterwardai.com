<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('billing:mark-overdue-invoices')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('billing:expire-subscriptions')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('billing:send-trial-ending-reminders')
    ->dailyAt('09:00')
    ->withoutOverlapping();

Schedule::command('queue:prune-batches --hours=48')
    ->daily()
    ->withoutOverlapping();

Schedule::command('model:prune')
    ->daily()
    ->withoutOverlapping();

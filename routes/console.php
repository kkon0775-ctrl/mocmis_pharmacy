<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::useCache('database');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

if (config('backup.enabled', true)) {
    Schedule::command('omcmis:backup')
        ->dailyAt((string) config('backup.schedule_time', '02:00'))
        ->withoutOverlapping();
}

Schedule::command('pharmacy:check-expiry')
    ->dailyAt('08:00')
    ->timezone('Asia/Phnom_Penh')
    ->onOneServer()
    ->withoutOverlapping(180);

Schedule::command('pharmacy:monthly-report')
    ->monthlyOn(1, '08:30')
    ->timezone('Asia/Phnom_Penh')
    ->onOneServer()
    ->withoutOverlapping(180);

Schedule::command('pharmacy:yearly-report')
    ->yearlyOn(1, 1, '09:00')
    ->timezone('Asia/Phnom_Penh')
    ->onOneServer()
    ->withoutOverlapping(180);

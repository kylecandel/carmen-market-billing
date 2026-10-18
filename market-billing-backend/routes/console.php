<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// On a hosted server: bills at 12:05 AM on the 1st, overdue check daily
Schedule::command('billings:generate-monthly')->monthlyOn(1, '00:05');
Schedule::command('billings:check-overdue')->dailyAt('00:10');
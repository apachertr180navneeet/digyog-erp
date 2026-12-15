<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily 7:00 PM IST auto check-out & auto-logout
Schedule::command('attendance:auto-checkout')
    ->dailyAt('19:00')
    ->timezone('Asia/Kolkata');

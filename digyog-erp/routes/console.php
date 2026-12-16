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

// Automatic Paid Leave carry-forward check daily at 12:05 AM IST
Schedule::call(function () {
    $year = now('Asia/Kolkata')->year;
    foreach (\Illuminate\Support\Facades\DB::table('employees')->where('status', 'Active')->pluck('id') as $empId) {
        \App\Http\Controllers\LeaveController::ensureEmployeeBalancesForYear((int) $empId, $year);
    }
})->dailyAt('00:05')->timezone('Asia/Kolkata');

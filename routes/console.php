<?php

use App\Native\MenuBarTimer;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The desktop app runs schedule:run every minute while it is open.
Schedule::call(fn (MenuBarTimer $menuBarTimer) => $menuBarTimer->refresh())
    ->name('menu-bar-timer')
    ->everyMinute();

// Hourly rather than daily: the app is often closed at any fixed time, and each item is only
// looked up again after a day (ShoppingPriceWatcher). The lock expires quickly, because quitting
// the app mid-run would otherwise block the refresh for a day.
Schedule::command('releia:refresh-shopping-prices')
    ->hourly()
    ->withoutOverlapping(expiresAt: 15);

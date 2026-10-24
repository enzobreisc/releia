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

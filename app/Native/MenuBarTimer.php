<?php

namespace App\Native;

use App\Services\ReadingTimer;
use Native\Desktop\Facades\MenuBar;

/**
 * Minutes of the running timer next to the menu bar icon, so the session can be
 * followed without opening the window. Refreshed on every timer action and once
 * a minute by the scheduler (routes/console.php).
 */
final class MenuBarTimer
{
    private const PAUSED_PREFIX = '❚❚ ';

    public function __construct(private readonly ReadingTimer $timer) {}

    public function refresh(): void
    {
        // Outside the desktop app (tests, artisan in a terminal) there is no menu bar to talk to.
        if (! config('nativephp-internal.running')) {
            return;
        }

        MenuBar::label($this->label());
    }

    public function label(): string
    {
        $timer = $this->timer->current();

        if ($timer === null) {
            return '';
        }

        $minutes = intdiv($this->timer->elapsedSeconds($timer), 60).' min';

        return $timer['paused_at'] === null ? $minutes : self::PAUSED_PREFIX.$minutes;
    }
}

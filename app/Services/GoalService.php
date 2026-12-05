<?php

namespace App\Services;

use App\Models\Setting;

class GoalService
{
    public const YEARLY_SETTING = 'yearly_goal';

    public const DAILY_SETTING = 'daily_goal';

    public function yearly(): ?int
    {
        $goal = Setting::get(self::YEARLY_SETTING);

        return is_int($goal) ? $goal : null;
    }

    public function daily(): ?int
    {
        $goal = Setting::get(self::DAILY_SETTING);

        return is_int($goal) ? $goal : null;
    }

    /** A null goal clears it. */
    public function save(?int $yearly, ?int $daily): void
    {
        Setting::put(self::YEARLY_SETTING, $yearly);
        Setting::put(self::DAILY_SETTING, $daily);
    }
}

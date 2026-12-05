<?php

namespace App\Services;

use App\Enums\Locale;
use App\Models\Setting;

class LocaleService
{
    public function change(Locale $locale): void
    {
        Setting::put(Locale::SETTING, $locale->value);
        app()->setLocale($locale->value);
    }
}

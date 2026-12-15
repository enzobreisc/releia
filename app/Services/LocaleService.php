<?php

namespace App\Services;

use App\Enums\Locale;
use App\Models\Setting;
use Illuminate\Support\Carbon;

class LocaleService
{
    public function change(Locale $locale): void
    {
        Setting::put(Locale::SETTING, $locale->value);
        $this->apply($locale);
    }

    public function stored(): Locale
    {
        $stored = Setting::get(Locale::SETTING);

        return (is_string($stored) ? Locale::tryFrom($stored) : null)
            ?? Locale::from(config('app.locale'));
    }

    public function applyStored(): void
    {
        $this->apply($this->stored());
    }

    private function apply(Locale $locale): void
    {
        app()->setLocale($locale->value);
        Carbon::setLocale($locale->value);
    }
}

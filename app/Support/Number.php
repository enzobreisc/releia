<?php

namespace App\Support;

use App\Enums\Locale;

final class Number
{
    public static function format(int $value): string
    {
        $isEnglish = app()->getLocale() === Locale::En->value;

        return number_format($value, 0, '', $isEnglish ? ',' : '.');
    }
}

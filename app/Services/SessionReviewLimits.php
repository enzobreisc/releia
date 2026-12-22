<?php

namespace App\Services;

final class SessionReviewLimits
{
    public const MAX_SECONDS = 3 * 3600;

    public const MAX_PAGES_PER_HOUR = 150;

    public const MIN_PAGES_FOR_PACE = 20;

    /**
     * @return array{max_seconds: int, max_pages_per_hour: int, min_pages_for_pace: int}
     */
    public static function toArray(): array
    {
        return [
            'max_seconds' => self::MAX_SECONDS,
            'max_pages_per_hour' => self::MAX_PAGES_PER_HOUR,
            'min_pages_for_pace' => self::MIN_PAGES_FOR_PACE,
        ];
    }
}

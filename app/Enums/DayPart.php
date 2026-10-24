<?php

namespace App\Enums;

/** Part of the day a reading session started in, for the pace insights. */
enum DayPart: string
{
    case Night = 'night';
    case Morning = 'morning';
    case Afternoon = 'afternoon';
    case Evening = 'evening';

    private const MORNING_STARTS_AT = 5;

    private const AFTERNOON_STARTS_AT = 12;

    private const EVENING_STARTS_AT = 18;

    public static function fromHour(int $hour): self
    {
        return match (true) {
            $hour < self::MORNING_STARTS_AT => self::Night,
            $hour < self::AFTERNOON_STARTS_AT => self::Morning,
            $hour < self::EVENING_STARTS_AT => self::Afternoon,
            default => self::Evening,
        };
    }

    /** Reads after "you read faster…": "de manhã", "à noite". */
    public function label(): string
    {
        return match ($this) {
            self::Night => __('de madrugada'),
            self::Morning => __('de manhã'),
            self::Afternoon => __('à tarde'),
            self::Evening => __('à noite'),
        };
    }
}

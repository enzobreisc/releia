<?php

namespace App\Support;

/**
 * sRGB color math on [red, green, blue] triples of 0-255 integers (WCAG definitions).
 */
final class Color
{
    private const CHANNEL_MAX = 255;

    private const LINEAR_THRESHOLD = 0.03928;

    private const LINEAR_SLOPE_DIVISOR = 12.92;

    private const GAMMA_OFFSET = 0.055;

    private const GAMMA_SCALE = 1.055;

    private const GAMMA = 2.4;

    private const CONTRAST_OFFSET = 0.05;

    private const RED_WEIGHT = 0.2126;

    private const GREEN_WEIGHT = 0.7152;

    private const BLUE_WEIGHT = 0.0722;

    private const QUANTIZE_SHIFT = 4;

    /** @var array{int, int, int} */
    public const WHITE = [255, 255, 255];

    /** @var array{int, int, int} */
    public const BLACK = [0, 0, 0];

    /**
     * @param  array{int, int, int}  $rgb
     */
    public static function luminance(array $rgb): float
    {
        [$red, $green, $blue] = array_map(self::linear(...), $rgb);

        return self::RED_WEIGHT * $red + self::GREEN_WEIGHT * $green + self::BLUE_WEIGHT * $blue;
    }

    /**
     * @param  array{int, int, int}  $first
     * @param  array{int, int, int}  $second
     */
    public static function contrast(array $first, array $second): float
    {
        $lighter = max(self::luminance($first), self::luminance($second));
        $darker = min(self::luminance($first), self::luminance($second));

        return ($lighter + self::CONTRAST_OFFSET) / ($darker + self::CONTRAST_OFFSET);
    }

    /**
     * HSV saturation: 0 for greys, 1 for pure colors.
     *
     * @param  array{int, int, int}  $rgb
     */
    public static function saturation(array $rgb): float
    {
        $max = max($rgb);

        return $max === 0 ? 0.0 : ($max - min($rgb)) / $max;
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    public static function isNearWhite(array $rgb, int $floor): bool
    {
        return min($rgb) >= $floor;
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    public static function isNearBlack(array $rgb, int $ceiling): bool
    {
        return max($rgb) <= $ceiling;
    }

    /**
     * Pixels sharing the same top bits of every channel fall into one bucket.
     *
     * @param  array{int, int, int}  $rgb
     */
    public static function bucket(array $rgb): int
    {
        [$red, $green, $blue] = array_map(fn (int $channel) => $channel >> self::QUANTIZE_SHIFT, $rgb);

        return ($red << 8) | ($green << 4) | $blue;
    }

    /**
     * @param  list<array{int, int, int}>  $pixels
     * @return array{int, int, int}
     */
    public static function average(array $pixels): array
    {
        $count = count($pixels);
        $sums = [0, 0, 0];

        foreach ($pixels as $pixel) {
            foreach ($pixel as $channel => $value) {
                $sums[$channel] += $value;
            }
        }

        return [
            (int) round($sums[0] / $count),
            (int) round($sums[1] / $count),
            (int) round($sums[2] / $count),
        ];
    }

    /**
     * Moves the color towards the target: 0 keeps it, 1 is the target.
     *
     * @param  array{int, int, int}  $rgb
     * @param  array{int, int, int}  $target
     * @return array{int, int, int}
     */
    public static function mix(array $rgb, array $target, float $amount): array
    {
        return [
            (int) round($rgb[0] + ($target[0] - $rgb[0]) * $amount),
            (int) round($rgb[1] + ($target[1] - $rgb[1]) * $amount),
            (int) round($rgb[2] + ($target[2] - $rgb[2]) * $amount),
        ];
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    public static function toHex(array $rgb): string
    {
        return sprintf('#%02x%02x%02x', ...$rgb);
    }

    private static function linear(int $channel): float
    {
        $value = $channel / self::CHANNEL_MAX;

        return $value <= self::LINEAR_THRESHOLD
            ? $value / self::LINEAR_SLOPE_DIVISOR
            : (($value + self::GAMMA_OFFSET) / self::GAMMA_SCALE) ** self::GAMMA;
    }
}

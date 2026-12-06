<?php

namespace App\Services;

use App\Support\Color;
use GdImage;

/**
 * The spine color is read from the cover once, when the cover is stored, so the shelf needs no image work.
 */
class SpineColor
{
    /** The spine is the left edge of the cover. */
    private const STRIP_RATIO = 0.06;

    /** Covers are scaled to this width before sampling: enough detail, a fraction of the pixels. */
    private const SAMPLE_WIDTH = 120;

    private const WHITE_FLOOR = 232;

    private const BLACK_CEILING = 24;

    private const MIN_SATURATION = 0.25;

    /**
     * A color must cover this share of all sampled pixels to count. Near-white paper dilutes the share, so a
     * colored title is a small share even when it is the cover's only color; specks of anti-aliasing stay below it.
     */
    private const MIN_BUCKET_SHARE = 0.003;

    /** A cover with no color to speak of keeps its own tone, pulled this far towards a neutral grey. */
    private const MUTED_TARGET = [128, 128, 128];

    private const MUTED_AMOUNT = 0.3;

    /** A strip whose average channel is below this is dark enough for a grey spine. */
    private const DARK_STRIP_CHANNEL = 80;

    private const MIN_TEXT_CONTRAST = 4.5;

    private const MIN_BACKGROUND_CONTRAST = 1.5;

    /** Luminance above which a spine gets darker text on it than white text. */
    private const LIGHT_SPINE_LUMINANCE = 0.18;

    private const APP_BACKGROUND = [6, 8, 12];

    private const DARK_TEXT = [11, 15, 22];

    private const FIT_STEPS = 50;

    /**
     * Null only when the image cannot be read; a cover without a clear color gets a muted tint of its own tone.
     */
    public function fromImage(string $contents): ?string
    {
        $sample = $this->sample($contents);

        if ($sample === null) {
            return null;
        }

        $stripWidth = max(1, (int) round(imagesx($sample) * self::STRIP_RATIO));
        $strip = [];
        $cover = [];

        for ($x = 0; $x < imagesx($sample); $x++) {
            for ($y = 0; $y < imagesy($sample); $y++) {
                $pixel = $this->pixel($sample, $x, $y);
                $cover[] = $pixel;

                if ($x < $stripWidth) {
                    $strip[] = $pixel;
                }
            }
        }

        $color = $this->dominantSaturated($strip)
            ?? ($this->isDark($strip) ? $this->dominant($strip, fn () => true) : null)
            ?? $this->dominantSaturated($cover)
            ?? $this->mutedTone($cover);

        return Color::toHex($this->fitForSpine($color));
    }

    /**
     * @return GdImage|null the cover scaled down, or null when GD is missing or cannot read the image
     */
    private function sample(string $contents): ?GdImage
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        // GD warns on corrupt input; that outcome is the "no color" answer, not an error to report.
        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            return null;
        }

        $sample = imagescale($image, self::SAMPLE_WIDTH, -1, IMG_NEAREST_NEIGHBOUR);

        return $sample === false ? null : $sample;
    }

    /**
     * @return array{int, int, int}
     */
    private function pixel(GdImage $image, int $x, int $y): array
    {
        $value = imagecolorat($image, $x, $y);

        return [($value >> 16) & 0xFF, ($value >> 8) & 0xFF, $value & 0xFF];
    }

    /**
     * @param  list<array{int, int, int}>  $pixels
     * @return array{int, int, int}|null
     */
    private function dominantSaturated(array $pixels): ?array
    {
        return $this->dominant($pixels, fn (array $rgb) => Color::saturation($rgb) >= self::MIN_SATURATION);
    }

    /**
     * The most frequent color among the pixels that are neither near-white nor near-black and pass the filter.
     *
     * @param  list<array{int, int, int}>  $pixels
     * @param  callable(array{int, int, int}): bool  $accept
     * @return array{int, int, int}|null
     */
    private function dominant(array $pixels, callable $accept): ?array
    {
        $buckets = [];

        foreach ($pixels as $pixel) {
            if (Color::isNearWhite($pixel, self::WHITE_FLOOR) || Color::isNearBlack($pixel, self::BLACK_CEILING)) {
                continue;
            }

            $buckets[Color::bucket($pixel)][] = $pixel;
        }

        usort($buckets, fn (array $a, array $b) => count($b) <=> count($a));
        $minimum = count($pixels) * self::MIN_BUCKET_SHARE;

        foreach ($buckets as $members) {
            if (count($members) < $minimum) {
                return null;
            }

            $average = Color::average($members);

            if ($accept($average)) {
                return $average;
            }
        }

        return null;
    }

    /**
     * @param  list<array{int, int, int}>  $pixels
     * @return array{int, int, int}
     */
    private function mutedTone(array $pixels): array
    {
        return Color::mix(Color::average($pixels), self::MUTED_TARGET, self::MUTED_AMOUNT);
    }

    /**
     * @param  list<array{int, int, int}>  $pixels
     */
    private function isDark(array $pixels): bool
    {
        $average = Color::average($pixels);

        return array_sum($average) / 3 < self::DARK_STRIP_CHANNEL;
    }

    /**
     * Mixes the color towards white or black until it stands out from the app background and
     * reads with white or dark text at WCAG AA contrast.
     *
     * @param  array{int, int, int}  $rgb
     * @return array{int, int, int}
     */
    private function fitForSpine(array $rgb): array
    {
        $needsLighter = Color::contrast($rgb, self::APP_BACKGROUND) < self::MIN_BACKGROUND_CONTRAST
            || Color::luminance($rgb) >= self::LIGHT_SPINE_LUMINANCE;
        $target = $needsLighter ? Color::WHITE : Color::BLACK;

        for ($step = 0; $step < self::FIT_STEPS; $step++) {
            $candidate = Color::mix($rgb, $target, $step / self::FIT_STEPS);

            if ($this->isLegible($candidate)) {
                return $candidate;
            }
        }

        return $target;
    }

    /**
     * @param  array{int, int, int}  $rgb
     */
    private function isLegible(array $rgb): bool
    {
        $textContrast = max(Color::contrast($rgb, Color::WHITE), Color::contrast($rgb, self::DARK_TEXT));

        return Color::contrast($rgb, self::APP_BACKGROUND) >= self::MIN_BACKGROUND_CONTRAST
            && $textContrast >= self::MIN_TEXT_CONTRAST;
    }
}

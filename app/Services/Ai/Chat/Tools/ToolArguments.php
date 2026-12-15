<?php

namespace App\Services\Ai\Chat\Tools;

final readonly class ToolArguments
{
    private const DEFAULT_MAX_TEXT_LENGTH = 100;

    /** @param array<string, mixed> $values */
    public function __construct(private array $values) {}

    public function text(string $key, int $maxLength = self::DEFAULT_MAX_TEXT_LENGTH): ?string
    {
        $value = $this->values[$key] ?? null;

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : mb_substr($trimmed, 0, $maxLength);
    }

    /** Tells a value the model left out from one it sent badly, which must be refused rather than dropped. */
    public function has(string $key): bool
    {
        return ($this->values[$key] ?? null) !== null;
    }

    /** A value sent for the key that is not text, so the tool can refuse it instead of dropping a filter. */
    public function isNotText(string $key): bool
    {
        $value = $this->values[$key] ?? null;

        return $value !== null && ! is_string($value);
    }

    /** Small models send numbers as strings, so digits are accepted in both shapes. */
    public function integer(string $key, int $min, int $max): ?int
    {
        $value = $this->values[$key] ?? null;

        if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]);

        return is_int($integer) ? $integer : null;
    }

    /** @param list<string> $allowed */
    public function oneOf(string $key, array $allowed): ?string
    {
        $value = $this->values[$key] ?? null;

        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }

    public function flag(string $key): bool
    {
        return in_array($this->values[$key] ?? null, [true, 'true'], true);
    }
}

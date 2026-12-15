<?php

namespace App\Services\Ai\Chat\Tools;

/**
 * @template T of object
 */
final readonly class TitleMatch
{
    public const MAX_CHOICES = 5;

    /** @param list<T> $records */
    private function __construct(
        public TitleMatchKind $kind,
        private array $records,
    ) {}

    /**
     * @template R of object
     *
     * @param  list<R>  $records
     * @return self<R>
     */
    public static function of(array $records, bool $exact): self
    {
        return new self(self::kindOf(count($records), $exact), array_slice($records, 0, self::MAX_CHOICES));
    }

    private static function kindOf(int $count, bool $exact): TitleMatchKind
    {
        return match (true) {
            $count === 0 => TitleMatchKind::None,
            $count > 1 => TitleMatchKind::Ambiguous,
            $exact => TitleMatchKind::Exact,
            default => TitleMatchKind::Unique,
        };
    }

    /** @return T|null */
    public function one(): ?object
    {
        return in_array($this->kind, [TitleMatchKind::Exact, TitleMatchKind::Unique], true) ? $this->records[0] : null;
    }

    /** @return list<T> */
    public function records(): array
    {
        return $this->records;
    }
}

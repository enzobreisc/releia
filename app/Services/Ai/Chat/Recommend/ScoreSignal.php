<?php

namespace App\Services\Ai\Chat\Recommend;

/** One part of a book's score, with the sentence that explains it when the reader's taste is the reason. */
final readonly class ScoreSignal
{
    public function __construct(
        public int $points,
        public ?string $reason = null,
    ) {}

    public static function none(): self
    {
        return new self(0);
    }
}

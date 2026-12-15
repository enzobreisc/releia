<?php

namespace App\Services\Ai\Chat\Recommend;

use App\Services\BookLookup\BookCandidate;

final readonly class Recommendation
{
    public function __construct(
        public BookCandidate $book,
        public float $score,
        public string $reason,
        public string $authorKey,
    ) {}
}

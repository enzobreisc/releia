<?php

namespace App\Services\Ai\Chat\Recommend;

/** The new books found for a taste profile; unavailable when Open Library answered none of the searches. */
final readonly class CandidateSearch
{
    /** @param list<SearchedBook> $books */
    public function __construct(
        public array $books,
        public bool $unavailable,
    ) {}
}

<?php

namespace App\Services\BookLookup;

final readonly class AuthorFacts
{
    public function __construct(
        public ?int $birthYear,
        public ?int $deathYear,
        public ?string $topWork,
        public ?int $workCount,
    ) {}
}

<?php

namespace App\Services\Ai\Chat\Recommend;

use App\Services\BookLookup\BookCandidate;

/** A new book found by a search, with the top genre it was searched by, if any. */
final readonly class SearchedBook
{
    public function __construct(
        public BookCandidate $book,
        public ?string $searchedGenre,
    ) {}
}

<?php

namespace App\Services\Recommendation;

use App\Services\BookLookup\BookCandidate;
use App\Services\BookLookup\OpenLibraryAvailability;
use App\Services\BookLookup\OpenLibraryProvider;
use App\Support\BookIdentity;

final class CandidateFinder
{
    public function __construct(
        private readonly OpenLibraryProvider $openLibrary,
        private readonly CandidateCache $cache,
        private readonly OpenLibraryAvailability $availability,
    ) {}

    /**
     * @return list<Suggestion>
     */
    public function forSource(Source $source, int $page, SuggestionSearch $search): array
    {
        $author = $source->author;

        if ($author === null) {
            return [];
        }

        // Most authors do not fill every page, and an empty one would leave them out of the search.
        $candidates = $this->worksOf($author, $page, $search);

        if ($candidates === [] && $page > 1 && ! $this->availability->hasJustFailed()) {
            $candidates = $this->worksOf($author, 1, $search);
        }

        $suggestions = [];

        foreach ($candidates as $candidate) {
            // The author search also returns works by co-authors and namesakes: only valid if the author is on the work.
            if (! $candidate->isUsable() || ! $this->isBy($candidate, $source)) {
                continue;
            }

            $suggestions[] = new Suggestion($candidate, $source->authorReason($source->title), $source);
        }

        return $suggestions;
    }

    /**
     * @return list<BookCandidate>
     */
    private function worksOf(string $author, int $page, SuggestionSearch $search): array
    {
        $authorKey = BookIdentity::normalize($author);

        return $search->answerTo(
            "{$authorKey}:p{$page}",
            fn () => $this->cache->remember(
                "author:{$authorKey}:p{$page}",
                fn () => $this->openLibrary->searchByAuthor($author, $page),
            ),
        );
    }

    private function isBy(BookCandidate $candidate, Source $source): bool
    {
        return array_any($candidate->authors, $source->matchesAuthor(...));
    }
}

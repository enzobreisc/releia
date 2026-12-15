<?php

namespace App\Services\Ai\Chat\Recommend;

use App\Services\Ai\Chat\Taste\TasteProfile;
use App\Services\Ai\Chat\Tools\OwnedBooks;
use App\Services\BookLookup\BookCandidate;
use App\Services\BookLookup\OpenLibraryAvailability;
use App\Services\BookLookup\OpenLibraryProvider;
use App\Services\Recommendation\AuthorNameMatch;

/** Runs the planned searches and keeps the Brazilian, not yet owned books they return. */
final class CandidateSearcher
{
    public function __construct(
        private readonly OpenLibraryProvider $openLibrary,
        private readonly OpenLibraryAvailability $availability,
        private readonly OwnedBooks $owned = new OwnedBooks,
    ) {}

    public function search(TasteProfile $profile): CandidateSearch
    {
        $searches = SearchPlanner::plan($profile);
        $ownedKeys = $this->owned->keys();
        $pool = new CandidatePool;
        $answered = false;

        foreach ($searches as $search) {
            if ($this->availability->isUnavailable()) {
                break;
            }

            $works = $this->openLibrary->searchWorks($search->author, $search->genre, null);
            $answered = $answered || ! $this->availability->hasJustFailed();

            foreach ($works as $work) {
                if ($this->isNewCandidate($work, $search, $ownedKeys)) {
                    $pool->add(new SearchedBook($work, $search->genre));
                }
            }
        }

        return new CandidateSearch($pool->all(), unavailable: $searches !== [] && ! $answered);
    }

    /** @param array<string, true> $ownedKeys */
    private function isNewCandidate(BookCandidate $work, RecommendationSearch $search, array $ownedKeys): bool
    {
        return $work->isUsable()
            && ($search->author === null || AuthorNameMatch::matchesAny($search->author, $work->authors))
            && ! $this->owned->holds($work, $ownedKeys);
    }
}

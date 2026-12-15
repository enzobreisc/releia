<?php

namespace App\Services\Recommendation;

use App\Models\Recommendation;
use App\Services\BookLookup\BookCandidate;

/** What the library and the suggestions already hold about a book found outside them. */
final class CandidateRecords
{
    public function __construct(private readonly BlockedKeys $blockedKeys) {}

    public function isInLibrary(BookCandidate $candidate): bool
    {
        return array_intersect(SuggestionCollector::keysOf($candidate), $this->blockedKeys->libraryKeys()) !== [];
    }

    /** The newest suggestion of the same work, whatever its status: a dismissed one must not come back. */
    public function recommendationFor(BookCandidate $candidate): ?Recommendation
    {
        $keys = SuggestionCollector::keysOf($candidate);

        return Recommendation::query()
            ->latest('id')
            ->get()
            ->first(fn (Recommendation $recommendation): bool => array_intersect($this->blockedKeys->keysOf($recommendation), $keys) !== []);
    }
}

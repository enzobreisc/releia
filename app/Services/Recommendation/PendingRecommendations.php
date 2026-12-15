<?php

namespace App\Services\Recommendation;

use App\Enums\RecommendationOrigin;
use App\Enums\RecommendationStatus;
use App\Models\Recommendation;
use App\Services\BookLookup\BookCandidate;

final class PendingRecommendations
{
    /** Pending suggestions kept: above this the oldest ones expire. */
    private const MAX_PENDING = 60;

    /**
     * @param  list<Suggestion>  $suggestions
     * @return list<int> the ids of the created suggestions
     */
    public function store(array $suggestions): array
    {
        $ids = [];

        foreach ($suggestions as $suggestion) {
            // Want-to-read books leave the library when they move to the shopping list, and deleting
            // a book deletes the suggestions based on it, so only a rated book is kept as the basis.
            $basedOnBookId = $suggestion->basedOn->origin === SourceOrigin::Rated ? $suggestion->basedOn->book?->id : null;

            $ids[] = $this->create($suggestion->candidate, $suggestion->reason, $basedOnBookId);
        }

        return $ids;
    }

    /** A book the assistant found for the user, saved as a suggestion based on no book of the library. */
    public function storeFromAssistant(BookCandidate $candidate): int
    {
        return $this->create($candidate, __('Sugerido pelo assistente'), null, RecommendationOrigin::Assistant);
    }

    public function expireOverflow(): void
    {
        $keep = Recommendation::query()->where('status', RecommendationStatus::New)->latest('id')->limit(self::MAX_PENDING)->pluck('id');

        Recommendation::query()
            ->where('status', RecommendationStatus::New)
            ->whereNotIn('id', $keep)
            ->update(['status' => RecommendationStatus::Expired]);
    }

    private function create(
        BookCandidate $candidate,
        string $reason,
        ?int $basedOnBookId,
        ?RecommendationOrigin $origin = null,
    ): int {
        return Recommendation::create([
            'title' => $candidate->title,
            'author' => $candidate->authors === [] ? null : implode(', ', $candidate->authors),
            'isbn_13' => $candidate->isbn13,
            'cover_url' => $candidate->coverUrl,
            'work_key' => $candidate->workKey,
            'reason' => $reason,
            'pages' => $candidate->pages,
            'based_on_book_id' => $basedOnBookId,
            'origin' => $origin,
            'status' => RecommendationStatus::New,
        ])->id;
    }
}

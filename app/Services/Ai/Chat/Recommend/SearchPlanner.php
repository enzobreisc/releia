<?php

namespace App\Services\Ai\Chat\Recommend;

use App\Models\Book;
use App\Services\Ai\Chat\Taste\TasteProfile;
use App\Services\Ai\Chat\Taste\TasteStat;

/** The provider searches that find books the reader may like, in order of importance, capped to keep the request short. */
final class SearchPlanner
{
    public const MAX_SEARCHES = 4;

    /** @return list<RecommendationSearch> */
    public static function plan(TasteProfile $profile): array
    {
        $searches = [];
        $searchedAuthors = [];

        foreach ([...TasteSignals::highRatedAuthors($profile), ...TasteSignals::mostReadAuthors($profile)] as $author) {
            $key = Book::normalizeSearch($author->name);

            if (isset($searchedAuthors[$key]) || TasteSignals::isLowRated($author)) {
                continue;
            }

            $searchedAuthors[$key] = true;
            $searches[] = RecommendationSearch::byAuthor($author->name);
        }

        $genres = array_map(
            fn (TasteStat $genre): RecommendationSearch => RecommendationSearch::byGenre($genre->name),
            TasteSignals::topGenres($profile),
        );

        return array_slice([...$searches, ...$genres], 0, self::MAX_SEARCHES);
    }
}

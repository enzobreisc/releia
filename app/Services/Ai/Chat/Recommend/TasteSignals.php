<?php

namespace App\Services\Ai\Chat\Recommend;

use App\Services\Ai\Chat\Taste\TasteProfile;
use App\Services\Ai\Chat\Taste\TasteStat;

/** Which authors and genres of the taste profile count as loved, liked, low rated or top, with the same rounding as taste_profile. */
final class TasteSignals
{
    public const LIKED_RATING = 3.0;

    public const LOW_RATING = 2.0;

    private const RATING_PRECISION = 1;

    private const TOP_GENRE_COUNT = 3;

    /** @return list<TasteStat> the best rated first, then the most read */
    public static function highRatedAuthors(TasteProfile $profile): array
    {
        $authors = array_values(array_filter($profile->authors, self::isLoved(...)));
        usort($authors, self::byRatingThenReads(...));

        return $authors;
    }

    /** @return list<TasteStat> the most read first, authors without ratings included */
    public static function mostReadAuthors(TasteProfile $profile): array
    {
        $authors = array_values(array_filter($profile->authors, fn (TasteStat $stat): bool => $stat->booksRead > 0));
        usort($authors, self::byBooksRead(...));

        return $authors;
    }

    /** @return list<TasteStat> */
    public static function topGenres(TasteProfile $profile): array
    {
        $genres = array_values(array_filter($profile->genres, fn (TasteStat $stat): bool => $stat->booksRead > 0));
        usort($genres, self::byBooksRead(...));

        return array_slice($genres, 0, self::TOP_GENRE_COUNT);
    }

    public static function rating(TasteStat $stat): ?float
    {
        $average = $stat->averageRating();

        return $average === null ? null : round($average, self::RATING_PRECISION);
    }

    public static function isLoved(TasteStat $stat): bool
    {
        $rating = self::rating($stat);

        return $rating !== null && $rating >= TasteProfile::HIGH_RATING;
    }

    /** Read without a rating counts as liked. */
    public static function isLiked(TasteStat $stat): bool
    {
        $rating = self::rating($stat);

        if ($rating === null) {
            return $stat->booksRead > 0;
        }

        return $rating >= self::LIKED_RATING && $rating < TasteProfile::HIGH_RATING;
    }

    public static function isLowRated(TasteStat $stat): bool
    {
        $rating = self::rating($stat);

        return $rating !== null && $rating <= self::LOW_RATING;
    }

    /** More books given up than finished: the reader tends to drop this author or genre. */
    public static function isMostlyAbandoned(TasteStat $stat): bool
    {
        return $stat->abandoned > $stat->booksRead;
    }

    private static function byRatingThenReads(TasteStat $first, TasteStat $second): int
    {
        return (self::rating($second) ?? 0) <=> (self::rating($first) ?? 0)
            ?: $second->booksRead <=> $first->booksRead
            ?: strcmp($first->name, $second->name);
    }

    private static function byBooksRead(TasteStat $first, TasteStat $second): int
    {
        return $second->booksRead <=> $first->booksRead ?: strcmp($first->name, $second->name);
    }
}

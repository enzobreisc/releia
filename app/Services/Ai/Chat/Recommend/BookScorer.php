<?php

namespace App\Services\Ai\Chat\Recommend;

use App\Models\Book;
use App\Services\Ai\Chat\Taste\TasteProfile;
use App\Services\Ai\Chat\Taste\TasteStat;
use App\Services\BookLookup\BookCandidate;
use App\Services\Recommendation\AuthorNameMatch;

/**
 * Scores a candidate from the reader's taste. Each weight is a fixed number of points, so the order is stable and explainable.
 */
final class BookScorer
{
    private const AUTHOR_LOVED = 6;

    private const AUTHOR_LIKED = 3;

    private const ABANDONED_AUTHOR = 5;

    private const GENRE_MATCH = 2;

    private const GENRE_LOVED_BONUS = 1;

    private const ABANDONED_GENRE = 2;

    /** Popularity adds less than one point, whatever its size: popularity / (popularity + scale). */
    private const POPULARITY_SCALE = 1000;

    private const FALLBACK_REASON = 'Do mesmo autor de livros que você leu.';

    private const AUTHOR_REASON = 'Você leu %s de %s%s.';

    private const AUTHOR_RATING_PART = ', com média %s';

    private const GENRE_REASON = 'Gênero que você lê muito: %s%s.';

    private const GENRE_RATING_PART = ' (média %s)';

    private const DECIMAL_SEPARATOR = ',';

    public function score(SearchedBook $found, TasteProfile $profile): ?Recommendation
    {
        $authors = $this->matchingAuthors($found->book, $profile);

        if (array_any($authors, TasteSignals::isLowRated(...))) {
            return null;
        }

        $author = $this->bestAuthorSignal($authors);
        $genre = $this->genreSignal($found, $profile);

        return new Recommendation(
            book: $found->book,
            score: $author->points + $genre->points + self::popularityPoints($found->book),
            reason: $author->reason ?? $genre->reason ?? self::FALLBACK_REASON,
            authorKey: Book::normalizeSearch($found->book->authors[0] ?? $found->book->title),
        );
    }

    /** @return list<TasteStat> */
    private function matchingAuthors(BookCandidate $book, TasteProfile $profile): array
    {
        return array_values(array_filter(
            $profile->authors,
            fn (TasteStat $stat): bool => AuthorNameMatch::matchesAny($stat->name, $book->authors),
        ));
    }

    /** @param list<TasteStat> $authors */
    private function bestAuthorSignal(array $authors): ScoreSignal
    {
        $signals = array_map(self::authorSignal(...), $authors);

        if ($signals === []) {
            return ScoreSignal::none();
        }

        usort($signals, fn (ScoreSignal $first, ScoreSignal $second): int => $second->points <=> $first->points);

        return $signals[0];
    }

    private static function authorSignal(TasteStat $author): ScoreSignal
    {
        $penalty = TasteSignals::isMostlyAbandoned($author) ? self::ABANDONED_AUTHOR : 0;

        if (TasteSignals::isLoved($author)) {
            return new ScoreSignal(self::AUTHOR_LOVED - $penalty, self::authorReason($author));
        }

        if (TasteSignals::isLiked($author)) {
            return new ScoreSignal(self::AUTHOR_LIKED - $penalty, self::authorReason($author));
        }

        return new ScoreSignal(-$penalty);
    }

    private static function authorReason(TasteStat $author): string
    {
        $rating = TasteSignals::rating($author);
        $ratingPart = $rating === null ? '' : sprintf(self::AUTHOR_RATING_PART, self::formatRating($rating));

        return sprintf(self::AUTHOR_REASON, self::bookCount($author->booksRead), $author->name, $ratingPart);
    }

    private function genreSignal(SearchedBook $found, TasteProfile $profile): ScoreSignal
    {
        $genreName = $found->searchedGenre ?? $found->book->genre;
        $stat = $genreName === null ? null : $profile->genres[Book::normalizeSearch($genreName)] ?? null;

        if ($stat === null) {
            return ScoreSignal::none();
        }

        $isTop = $found->searchedGenre !== null || $this->isTopGenre($stat, $profile);
        $penalty = TasteSignals::isMostlyAbandoned($stat) ? self::ABANDONED_GENRE : 0;

        if (! $isTop) {
            return new ScoreSignal(-$penalty);
        }

        $bonus = TasteSignals::isLoved($stat) ? self::GENRE_LOVED_BONUS : 0;

        return new ScoreSignal(self::GENRE_MATCH + $bonus - $penalty, self::genreReason($stat));
    }

    private function isTopGenre(TasteStat $stat, TasteProfile $profile): bool
    {
        return array_any(
            TasteSignals::topGenres($profile),
            fn (TasteStat $top): bool => Book::normalizeSearch($top->name) === Book::normalizeSearch($stat->name),
        );
    }

    private static function genreReason(TasteStat $genre): string
    {
        $rating = TasteSignals::rating($genre);
        $ratingPart = $rating === null ? '' : sprintf(self::GENRE_RATING_PART, self::formatRating($rating));

        return sprintf(self::GENRE_REASON, $genre->name, $ratingPart);
    }

    private static function popularityPoints(BookCandidate $book): float
    {
        $popularity = max(0, $book->popularity ?? 0);

        return $popularity / ($popularity + self::POPULARITY_SCALE);
    }

    private static function bookCount(int $count): string
    {
        return $count === 1 ? '1 livro' : "{$count} livros";
    }

    private static function formatRating(float $rating): string
    {
        return number_format($rating, 1, self::DECIMAL_SEPARATOR, '');
    }
}

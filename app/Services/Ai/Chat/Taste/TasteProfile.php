<?php

namespace App\Services\Ai\Chat\Taste;

final readonly class TasteProfile
{
    /** An author is high rated from this average; a 3.9 is not. */
    public const HIGH_RATING = 4.0;

    private const RATING_PRECISION = 1;

    private const TOP_LIST_LIMIT = 5;

    private const ABANDONED_LIST_LIMIT = 3;

    /**
     * @param  array<string, TasteStat>  $genres  keyed by the normalized genre name
     * @param  array<string, TasteStat>  $authors  keyed by the normalized author name
     */
    public function __construct(
        public ReadingHistory $history,
        public array $genres,
        public array $authors,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'books_read' => $this->history->booksRead,
            'top_genres' => $this->readingSummaries($this->genres, 'genre'),
            'top_authors' => $this->readingSummaries($this->authors, 'author'),
            'high_rated_authors' => $this->highRatedAuthors(),
            'abandoned' => [
                'authors' => $this->abandonedCounts($this->authors, 'author'),
                'genres' => $this->abandonedCounts($this->genres, 'genre'),
            ],
            'pace' => [
                'finished_last_12_months' => $this->history->finishedLast12Months,
                'average_days_to_finish' => $this->history->averageDaysToFinish,
            ],
            'average_pages' => $this->history->averagePages,
        ];
    }

    /**
     * @param  array<string, TasteStat>  $stats
     * @return list<array<string, mixed>>
     */
    private function readingSummaries(array $stats, string $nameKey): array
    {
        $readers = array_filter($stats, fn (TasteStat $stat): bool => $stat->booksRead > 0);
        usort($readers, self::byBooksRead(...));

        return array_map(fn (TasteStat $stat): array => [
            $nameKey => $stat->name,
            'books_read' => $stat->booksRead,
            'average_rating' => $this->roundedRating($stat),
        ], array_slice($readers, 0, self::TOP_LIST_LIMIT));
    }

    /** @return list<array<string, mixed>> */
    private function highRatedAuthors(): array
    {
        $highRated = array_filter($this->authors, fn (TasteStat $stat): bool => $this->isHighRated($stat));
        usort($highRated, self::byAverageRating(...));

        return array_map(fn (TasteStat $stat): array => [
            'author' => $stat->name,
            'average_rating' => $this->roundedRating($stat),
            'books_read' => $stat->booksRead,
        ], array_slice($highRated, 0, self::TOP_LIST_LIMIT));
    }

    /**
     * @param  array<string, TasteStat>  $stats
     * @return list<array<string, mixed>>
     */
    private function abandonedCounts(array $stats, string $nameKey): array
    {
        $abandoned = array_filter($stats, fn (TasteStat $stat): bool => $stat->abandoned > 0);
        usort($abandoned, self::byAbandonedCount(...));

        return array_map(fn (TasteStat $stat): array => [
            $nameKey => $stat->name,
            'count' => $stat->abandoned,
        ], array_slice($abandoned, 0, self::ABANDONED_LIST_LIMIT));
    }

    private function isHighRated(TasteStat $stat): bool
    {
        $rating = $this->roundedRating($stat);

        return $rating !== null && $rating >= self::HIGH_RATING;
    }

    private function roundedRating(TasteStat $stat): ?float
    {
        $average = $stat->averageRating();

        return $average === null ? null : round($average, self::RATING_PRECISION);
    }

    private static function byBooksRead(TasteStat $first, TasteStat $second): int
    {
        return $second->booksRead <=> $first->booksRead ?: strcmp($first->name, $second->name);
    }

    private static function byAverageRating(TasteStat $first, TasteStat $second): int
    {
        return $second->averageRating() <=> $first->averageRating()
            ?: $second->booksRead <=> $first->booksRead
            ?: strcmp($first->name, $second->name);
    }

    private static function byAbandonedCount(TasteStat $first, TasteStat $second): int
    {
        return $second->abandoned <=> $first->abandoned ?: strcmp($first->name, $second->name);
    }
}

<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\Reading;

final class BookSummary
{
    /**
     * The caller loads `authors` and `currentReading`.
     *
     * @return array<string, mixed>
     */
    public static function of(Book $book): array
    {
        $reading = $book->currentReading;

        $summary = [
            'id' => $book->id,
            'title' => $book->title,
            'authors' => $book->authors->pluck('name')->values()->all(),
            'pages' => $book->pages,
            'genre' => $book->genre,
            'status' => $reading?->status->value,
            'rating' => $reading?->rating,
            'finished_at' => $reading?->finished_at?->toDateString(),
        ];

        if ($reading === null) {
            return $summary;
        }

        return match ($reading->status) {
            ReadingStatus::Reading => [...$summary, 'progress_percent' => Reading::percentOf($reading->current_page, $book->pages)],
            ReadingStatus::Read => [...$summary, ...self::durationOf($reading)],
            default => $summary,
        };
    }

    /** @return array<string, mixed> */
    private static function durationOf(Reading $reading): array
    {
        if ($reading->started_at === null || $reading->finished_at === null) {
            return [];
        }

        return [
            'started_at' => $reading->started_at->toDateString(),
            'days_to_finish' => (int) $reading->started_at->diffInDays($reading->finished_at),
        ];
    }
}

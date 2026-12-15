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

        if ($reading === null || $reading->status !== ReadingStatus::Reading) {
            return $summary;
        }

        return [
            ...$summary,
            'progress_percent' => Reading::percentOf($reading->current_page, $book->pages),
        ];
    }
}

<?php

namespace App\Http\Presenters;

use App\Models\Reading;
use App\Models\ReadingSession;
use App\Services\TimelineEntry;
use Illuminate\Support\Collection;

final class TimelinePresenter
{
    /**
     * @return array{id: int, book_id: int, title: string, authors: string, cover_url: string|null, pages: int|null, rating: int|null, status: string, is_reread: bool, started_at: string, finished_at: string|null, daily_pages: list<array{day: string, pages: int}>}
     */
    public static function entry(TimelineEntry $entry): array
    {
        $reading = $entry->reading;

        return [
            'id' => $reading->id,
            'book_id' => $reading->book_id,
            'title' => $reading->book->title,
            'authors' => $reading->book->authors->pluck('name')->implode(', '),
            'cover_url' => BookPresenter::coverUrl($reading->book),
            'pages' => $reading->book->pages,
            'rating' => $reading->rating,
            'status' => $reading->status->value,
            'is_reread' => $entry->isReread,
            'started_at' => $entry->startedOn->toDateString(),
            'finished_at' => $entry->endedOn?->toDateString(),
            'daily_pages' => self::dailyPages($reading),
        ];
    }

    /**
     * @return list<array{day: string, pages: int}>
     */
    private static function dailyPages(Reading $reading): array
    {
        $pagesByDay = $reading->sessions
            ->groupBy(fn (ReadingSession $session) => $session->read_on->toDateString())
            ->sortKeys()
            ->map(fn (Collection $sessions, string $day) => [
                'day' => $day,
                'pages' => $sessions->sum(fn (ReadingSession $session) => $session->pages()),
            ])
            ->all();

        return array_values($pagesByDay);
    }
}

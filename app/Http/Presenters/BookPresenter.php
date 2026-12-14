<?php

namespace App\Http\Presenters;

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\Reading;
use App\Services\BookLookup\BookCandidate;
use App\Support\AuthorName;
use App\Support\PublisherKey;

final class BookPresenter
{
    /**
     * @return array{id: int, title: string, authors: string, cover_url: string|null, status: string|null, status_label: string|null, rating: int|null, queue_position: int|null, readings_count: int|null}
     */
    public static function card(Book $book, ?int $queuePosition = null): array
    {
        return [
            'id' => $book->id,
            'title' => $book->title,
            'authors' => $book->authors->pluck('name')->implode(', '),
            'cover_url' => self::coverUrl($book),
            'status' => $book->currentReading?->status->value,
            'status_label' => $book->currentReading?->status->label(),
            'rating' => $book->currentReading?->rating,
            'queue_position' => $queuePosition,
            'readings_count' => isset($book->readings_count) ? (int) $book->readings_count : null,
        ];
    }

    /**
     * Pages set the spine thickness; the publisher sets its height and look; the cover sets the color.
     *
     * @return array<string, mixed>
     */
    public static function spine(Book $book, ?int $queuePosition = null): array
    {
        return [
            ...self::card($book, $queuePosition),
            'author' => $book->authors->first()?->name,
            'author_surname' => AuthorName::lastName($book->authors->first()?->name),
            'publisher' => $book->publisher,
            'publisher_key' => PublisherKey::of($book->publisher),
            'pages' => $book->pages,
            'is_lying_down' => $book->is_lying_down,
            'spine_color' => $book->spine_color,
            'spine_url' => self::spineUrl($book),
            'spine_ratio' => self::spineRatio($book),
        ];
    }

    /**
     * The library's spine and shelf fields: progress of the current reading, the year it was finished.
     *
     * @return array<string, mixed>
     */
    public static function library(Book $book, ?int $queuePosition): array
    {
        $reading = $book->currentReading;

        return [
            ...self::spine($book, $queuePosition),
            'current_page' => $reading === null ? 0 : $reading->current_page,
            'percent' => $reading === null ? null : Reading::percentOf($reading->current_page, $book->pages),
            'published_year' => $book->published_year,
            'shelf_year' => $reading?->status === ReadingStatus::Read ? $reading->finished_at?->year : null,
        ];
    }

    /**
     * What the author page needs for one of the author's books: the reading's progress and dates.
     *
     * @return array<string, mixed>
     */
    public static function authorShelf(Book $book): array
    {
        $reading = $book->currentReading;

        return [
            'id' => $book->id,
            'title' => $book->title,
            'cover_url' => self::coverUrl($book),
            'status' => $reading?->status->value,
            'status_label' => $reading?->status->label(),
            'rating' => $reading?->rating,
            'pages' => $book->pages,
            'published_year' => $book->published_year,
            'current_page' => $reading === null ? 0 : $reading->current_page,
            'percent' => $reading === null ? null : Reading::percentOf($reading->current_page, $book->pages),
            'started_at' => $reading?->started_at?->toDateString(),
            'finished_at' => $reading?->finished_at?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Book $book): array
    {
        $reading = $book->currentReading;

        return [
            'id' => $book->id,
            'title' => $book->title,
            'subtitle' => $book->subtitle,
            'authors' => $book->authors->pluck('name')->implode(', '),
            'author_links' => $book->authors->map(fn ($author) => ['id' => $author->id, 'name' => $author->name])->values(),
            'isbn_13' => $book->isbn_13,
            'publisher' => $book->publisher,
            'published_year' => $book->published_year,
            'pages' => $book->pages,
            'genre' => $book->genre,
            'series' => $book->series,
            'series_position' => $book->series_position,
            'description' => $book->description,
            'cover_url' => self::coverUrl($book),
            'spine_url' => self::spineUrl($book),
            'spine_ratio' => self::spineRatio($book),
            'reading' => $reading === null ? null : [
                'id' => $reading->id,
                'status' => $reading->status->value,
                'abandon_reason' => $reading->abandon_reason,
                'rating' => $reading->rating,
                'review' => $reading->review,
                'started_at' => $reading->started_at?->toDateString(),
                'finished_at' => $reading->finished_at?->toDateString(),
                'current_page' => $reading->current_page,
            ],
            'readings_count' => $book->readings()->count(),
        ];
    }

    /**
     * @param  list<BookCandidate>  $candidates
     * @return list<array<string, mixed>>
     */
    public static function candidates(array $candidates): array
    {
        $isbns = array_values(array_filter(array_map(fn (BookCandidate $c) => $c->isbn13, $candidates)));

        /** @var array<string, int> $libraryIds */
        $libraryIds = Book::query()->whereIn('isbn_13', $isbns)->pluck('id', 'isbn_13')->all();

        return array_map(fn (BookCandidate $c) => self::candidate($c, $libraryIds), $candidates);
    }

    /**
     * @param  array<string, int>  $libraryIds  isbn_13 => book id
     * @return array<string, mixed>
     */
    public static function candidate(BookCandidate $candidate, array $libraryIds): array
    {
        return [
            ...$candidate->toArray(),
            'library_id' => $candidate->isbn13 !== null ? ($libraryIds[$candidate->isbn13] ?? null) : null,
        ];
    }

    public static function coverUrl(Book $book): ?string
    {
        return $book->cover_path === null
            ? null
            : route('books.cover', ['book' => $book, 'v' => $book->updated_at?->timestamp], absolute: false);
    }

    public static function spineUrl(Book $book): ?string
    {
        return $book->spine_path === null
            ? null
            : route('spines.show', $book, absolute: false).'?v='.$book->spine_version;
    }

    public static function spineRatio(Book $book): ?float
    {
        return $book->spine_path === null ? null : $book->spine_ratio;
    }
}

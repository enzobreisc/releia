<?php

namespace App\Services;

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\Reading;
use App\Models\ReadingSession;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @phpstan-type ReadingEntry array{book_id: int, title: string, day: string, started_on: string|null, is_first: bool}
 *
 * Pinned books and recent activity for the profile.
 *
 * Pins are a list of ids in the settings table, in pin order, so books needs no new column.
 * The list is small (at most MAX_PINS).
 */
class ProfileService
{
    public const MAX_PINS = 6;

    public const PINS_SETTING = 'pinned_books';

    public const ACTIVITY_LIMIT = 5;

    /** Reader name and bio, editable on the profile (the name is also used in the Home greeting). */
    private const READER_SETTING = 'reader';

    /**
     * Pinned books, in pin order. Ids of deleted books are skipped.
     *
     * @return Collection<int, Book>
     */
    public function pinned(): Collection
    {
        $ids = $this->pinnedIds();

        if ($ids === []) {
            return collect();
        }

        $books = Book::query()
            ->with(['authors', 'currentReading'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int $id) => $books->get($id))
            ->filter()
            ->values();
    }

    /**
     * @return array{name: string|null, bio: string|null}
     */
    public function reader(): array
    {
        $stored = Setting::get(self::READER_SETTING, []);
        $stored = is_array($stored) ? $stored : [];

        return [
            'name' => is_string($stored['name'] ?? null) ? $stored['name'] : null,
            'bio' => is_string($stored['bio'] ?? null) ? $stored['bio'] : null,
        ];
    }

    public function updateReader(?string $name, ?string $bio): void
    {
        Setting::put(self::READER_SETTING, [
            'name' => $name === null || trim($name) === '' ? null : trim($name),
            'bio' => $bio === null || trim($bio) === '' ? null : trim($bio),
        ]);
    }

    /** Pins a book. Returns false when the pin limit is reached. */
    public function pin(Book $book): bool
    {
        $ids = $this->pinnedIds();

        if (in_array($book->id, $ids, true)) {
            return true;
        }

        if (count($ids) >= self::MAX_PINS) {
            return false;
        }

        $ids[] = $book->id;
        Setting::put(self::PINS_SETTING, $ids);

        return true;
    }

    public function unpin(Book $book): void
    {
        Setting::put(self::PINS_SETTING, array_values(array_filter(
            $this->pinnedIds(),
            fn (int $id) => $id !== $book->id,
        )));
    }

    /**
     * Pinned ids in order. Ids of books that no longer exist are dropped.
     *
     * @return list<int>
     */
    public function pinnedIds(): array
    {
        $stored = Setting::get(self::PINS_SETTING, []);

        if (! is_array($stored)) {
            return [];
        }

        $ids = array_map('intval', $stored);
        $existing = Book::query()->whereIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all();

        return array_values(array_filter($ids, fn (int $id) => in_array($id, $existing, true)));
    }

    /**
     * The newest activity, at most ACTIVITY_LIMIT events. Each kind is cut to the limit
     * before the merge, so the merged list is exact.
     *
     * @return array<int, array<string, mixed>>
     */
    public function recentActivity(): array
    {
        $readings = $this->readingsNewestFirst();

        return collect($this->finishedEvents())
            ->concat($this->sessionEvents())
            ->concat($this->rereadEvents($readings))
            ->concat($this->addedEvents($readings))
            ->sortByDesc('date')
            ->take(self::ACTIVITY_LIMIT)
            ->values()
            ->all();
    }

    /**
     * Abandoned readings also have finished_at, so only read books count as finished.
     *
     * @return array<int, array<string, mixed>>
     */
    private function finishedEvents(): array
    {
        return Reading::query()
            ->with('book')
            ->where('status', ReadingStatus::Read->value)
            ->whereNotNull('finished_at')
            ->orderByDesc('finished_at')
            ->orderByDesc('id')
            ->limit(self::ACTIVITY_LIMIT)
            ->get()
            ->map(fn (Reading $reading) => [
                'type' => 'finished',
                'book_id' => $reading->book_id,
                'title' => $reading->book->title,
                'date' => $reading->finished_at->toDateString(),
                'rating' => $reading->rating,
            ])
            ->values()
            ->all();
    }

    /**
     * Sessions of one book on one day are summed into one event.
     *
     * @return array<int, array<string, mixed>>
     */
    private function sessionEvents(): array
    {
        return ReadingSession::query()
            ->join('readings', 'readings.id', '=', 'reading_sessions.reading_id')
            ->join('books', 'books.id', '=', 'readings.book_id')
            ->selectRaw('books.id AS book_id, books.title AS title, date(reading_sessions.read_on) AS day, SUM(MAX(reading_sessions.page_to - reading_sessions.page_from + 1, 0)) AS pages')
            ->groupBy('books.id', 'books.title', 'day')
            ->orderByDesc('day')
            ->orderByDesc('books.id')
            ->limit(self::ACTIVITY_LIMIT)
            ->toBase()
            ->get()
            ->map(fn (object $row) => [
                'type' => 'session',
                'book_id' => (int) $row->book_id,
                'title' => $row->title,
                'date' => $row->day,
                'pages' => (int) $row->pages,
            ])
            ->values()
            ->all();
    }

    /**
     * Books added on the same day form one event, with their count. The book and title
     * are given only when the day has a single book.
     *
     * @param  Collection<int, ReadingEntry>  $readings
     * @return array<int, array<string, mixed>>
     */
    private function addedEvents(Collection $readings): array
    {
        return $readings
            ->filter(fn (array $reading) => $reading['is_first'])
            ->groupBy('day')
            ->map(function (Collection $day, string $date) {
                $single = $day->count() === 1 ? $day->first() : null;

                return [
                    'type' => 'added',
                    'date' => $date,
                    'count' => $day->count(),
                    'book_id' => $single['book_id'] ?? null,
                    'title' => $single['title'] ?? null,
                ];
            })
            ->take(self::ACTIVITY_LIMIT)
            ->values()
            ->all();
    }

    /**
     * A reread is an event only once it has started, and is dated by its start.
     *
     * @param  Collection<int, ReadingEntry>  $readings
     * @return array<int, array<string, mixed>>
     */
    private function rereadEvents(Collection $readings): array
    {
        return $readings
            ->reject(fn (array $reading) => $reading['is_first'] || $reading['started_on'] === null)
            ->sortByDesc('started_on')
            ->take(self::ACTIVITY_LIMIT)
            ->map(fn (array $reading) => [
                'type' => 'reread',
                'book_id' => $reading['book_id'],
                'title' => $reading['title'],
                'date' => $reading['started_on'],
            ])
            ->values()
            ->all();
    }

    /**
     * Every reading, newest first. The first reading of each book is the one that adds it.
     *
     * @return Collection<int, ReadingEntry>
     */
    private function readingsNewestFirst(): Collection
    {
        $firstIds = array_flip(array_map('intval', Reading::query()
            ->selectRaw('MIN(id) AS id')
            ->groupBy('book_id')
            ->pluck('id')
            ->all()));

        return Reading::query()
            ->join('books', 'books.id', '=', 'readings.book_id')
            ->select('readings.id', 'readings.book_id', 'readings.created_at', 'readings.started_at', 'books.title')
            ->orderByDesc('readings.created_at')
            ->orderByDesc('readings.id')
            ->toBase()
            ->get()
            ->map(fn (object $row) => [
                'book_id' => (int) $row->book_id,
                'title' => (string) $row->title,
                'day' => Carbon::parse((string) $row->created_at)->toDateString(),
                'started_on' => $row->started_at === null ? null : Carbon::parse((string) $row->started_at)->toDateString(),
                'is_first' => isset($firstIds[$row->id]),
            ]);
    }
}

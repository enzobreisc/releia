<?php

namespace App\Services;

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\Reading;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * Pinned books, the reader's name and bio, and the books finished in a year, for the profile.
 *
 * Pins are a list of ids in the settings table, in pin order, so books needs no new column.
 * The list is small (at most MAX_PINS).
 */
class ProfileService
{
    public const MAX_PINS = 6;

    public const PINS_SETTING = 'pinned_books';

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
     * Read books finished in the year, one per book, in the order they were finished.
     *
     * @return Collection<int, Book>
     */
    public function finishedIn(int $year): Collection
    {
        return Reading::query()
            ->with(['book.authors', 'book.currentReading'])
            ->where('status', ReadingStatus::Read->value)
            ->whereBetween('finished_at', ["{$year}-01-01", "{$year}-12-31"])
            ->orderBy('finished_at')
            ->get()
            ->unique('book_id')
            ->map(fn (Reading $reading) => $reading->book)
            ->values();
    }
}

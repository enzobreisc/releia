<?php

namespace App\Services;

use App\Enums\ReadingStatus;
use App\Models\Book;
use Illuminate\Support\Collection;

/**
 * Reading summary of an author's books, each one judged by its current reading.
 */
final class AuthorReadingSummary
{
    private const int RATING_PRECISION = 1;

    /** Chip of an author with no finished book: the most active status first. */
    private const array CHIP_PRIORITY = [ReadingStatus::Reading, ReadingStatus::Abandoned, ReadingStatus::WantToRead];

    /**
     * @param  Collection<int, Book>  $books
     */
    public function __construct(private readonly Collection $books) {}

    public static function isRead(Book $book): bool
    {
        return $book->currentReading?->status === ReadingStatus::Read;
    }

    public function readCount(): int
    {
        return $this->readBooks()->count();
    }

    public function pagesRead(): int
    {
        return (int) $this->readBooks()->sum('pages');
    }

    public function averageRating(): ?float
    {
        $ratings = $this->readBooks()->map(fn (Book $book) => $book->currentReading?->rating)->filter();

        return $ratings->isEmpty() ? null : round($ratings->avg(), self::RATING_PRECISION);
    }

    /** The book whose reading finished last; undated reads sort as the oldest. */
    public function lastFinished(): ?Book
    {
        return $this->readBooks()
            ->sortByDesc(fn (Book $book) => [$book->currentReading?->finished_at, $book->currentReading?->id])
            ->first();
    }

    /** Shown only while the author has no finished book. */
    public function chipStatus(): ?ReadingStatus
    {
        if ($this->readCount() > 0) {
            return null;
        }

        $statuses = $this->books->map(fn (Book $book) => $book->currentReading?->status);

        return collect(self::CHIP_PRIORITY)->first(fn (ReadingStatus $status) => $statuses->contains($status));
    }

    /**
     * @return Collection<int, Book>
     */
    private function readBooks(): Collection
    {
        return $this->books->filter(self::isRead(...))->values();
    }
}

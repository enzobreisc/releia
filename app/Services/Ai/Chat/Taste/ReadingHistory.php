<?php

namespace App\Services\Ai\Chat\Taste;

/** Totals and averages over the reader's finished books, without any per-author or per-genre split. */
final readonly class ReadingHistory
{
    public function __construct(
        public int $booksRead,
        public int $finishedLast12Months,
        public ?int $averageDaysToFinish,
        public ?int $averagePages,
    ) {}
}

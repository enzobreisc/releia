<?php

namespace App\Services;

use App\Enums\ScanOutcome;
use App\Models\Book;
use App\Services\BookLookup\BookCandidate;

final readonly class ScanResult
{
    private function __construct(
        public ScanOutcome $outcome,
        public ?string $isbn = null,
        public ?Book $owned = null,
        public ?BookCandidate $candidate = null,
    ) {}

    public static function waiting(): self
    {
        return new self(ScanOutcome::Waiting);
    }

    public static function invalid(): self
    {
        return new self(ScanOutcome::Invalid);
    }

    public static function owned(string $isbn, Book $book): self
    {
        return new self(ScanOutcome::Owned, $isbn, owned: $book);
    }

    public static function found(string $isbn, BookCandidate $candidate): self
    {
        return new self(ScanOutcome::Found, $isbn, candidate: $candidate);
    }

    public static function unknown(string $isbn): self
    {
        return new self(ScanOutcome::Unknown, $isbn);
    }
}

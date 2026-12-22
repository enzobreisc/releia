<?php

namespace App\Services;

use App\Models\Book;
use App\Support\Isbn;

final class BookScanService
{
    public function __construct(private readonly BookLookupService $lookup) {}

    public function resolve(string $scannedCode): ScanResult
    {
        if (trim($scannedCode) === '') {
            return ScanResult::waiting();
        }

        $isbn = Isbn::toIsbn13($scannedCode);

        if ($isbn === null) {
            return ScanResult::invalid();
        }

        $owned = Book::query()->with(['authors', 'currentReading'])->where('isbn_13', $isbn)->first();

        if ($owned !== null) {
            return ScanResult::owned($isbn, $owned);
        }

        $candidate = $this->lookup->findByIsbn($isbn);

        return $candidate === null ? ScanResult::unknown($isbn) : ScanResult::found($isbn, $candidate);
    }
}

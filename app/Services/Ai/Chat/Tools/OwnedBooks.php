<?php

namespace App\Services\Ai\Chat\Tools;

use App\Models\Author;
use App\Models\Book;
use App\Services\BookLookup\BookCandidate;
use App\Support\BookIdentity;

/** The books already in the library, as identity keys that find new books can be checked against. */
final class OwnedBooks
{
    /** @return array<string, true> */
    public function keys(): array
    {
        $owned = [];

        foreach (Book::query()->with('authors:id,name')->get(['books.id', 'title', 'isbn_13', 'isbn_10']) as $book) {
            foreach (BookIdentity::keys($book->title, $this->authorNames($book), $book->isbn_13, $book->isbn_10) as $key) {
                $owned[$key] = true;
            }
        }

        return $owned;
    }

    /**
     * Every edition of a work counts, since a library book may match a different ISBN of the same work.
     *
     * @param  array<string, true>  $owned  from keys()
     */
    public function holds(BookCandidate $work, array $owned): bool
    {
        $keys = [];

        foreach ([$work->isbn13, ...$work->brazilianIsbns] as $isbn) {
            $keys = [...$keys, ...BookIdentity::keys($work->title, $work->authors, $isbn)];
        }

        return array_intersect_key(array_flip($keys), $owned) !== [];
    }

    /** @return list<string> */
    private function authorNames(Book $book): array
    {
        return array_values($book->authors->map(fn (Author $author): string => $author->name)->all());
    }
}

<?php

namespace App\Services;

use App\Models\Author;
use App\Models\Book;
use Illuminate\Support\Collection;

class LibrarySearch
{
    public const MIN_QUERY_LENGTH = 2;

    public const BOOK_LIMIT = 6;

    public const AUTHOR_LIMIT = 4;

    /**
     * @return array{books: Collection<int, Book>, authors: Collection<int, Author>}
     */
    public function search(string $query): array
    {
        $normalized = Book::normalizeSearch($query);

        if (mb_strlen($normalized) < self::MIN_QUERY_LENGTH) {
            return ['books' => new Collection, 'authors' => new Collection];
        }

        return ['books' => $this->books($query), 'authors' => $this->authors($normalized)];
    }

    /**
     * @return Collection<int, Book>
     */
    private function books(string $query): Collection
    {
        return Book::query()
            ->with(['authors', 'currentReading'])
            ->matchingSearch($query)
            ->orderByRaw('title COLLATE NOCASE')
            ->limit(self::BOOK_LIMIT)
            ->get();
    }

    /**
     * Names carry accents that SQLite's LIKE does not fold, so the match happens on the normalized name.
     *
     * @return Collection<int, Author>
     */
    private function authors(string $normalized): Collection
    {
        $terms = explode(' ', $normalized);

        return Author::query()
            ->withCount('books')
            ->has('books')
            ->orderByRaw('name COLLATE NOCASE')
            ->get()
            ->filter(fn (Author $author) => $this->nameContainsEvery($author->name, $terms))
            ->take(self::AUTHOR_LIMIT)
            ->values();
    }

    /**
     * @param  list<string>  $terms
     */
    private function nameContainsEvery(string $name, array $terms): bool
    {
        $normalized = Book::normalizeSearch($name);

        return collect($terms)->every(fn (string $term) => str_contains($normalized, $term));
    }
}

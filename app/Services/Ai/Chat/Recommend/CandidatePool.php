<?php

namespace App\Services\Ai\Chat\Recommend;

use App\Support\BookIdentity;

/** Books found by several searches, each once; a book found by a genre search keeps that origin. */
final class CandidatePool
{
    /** @var array<int, SearchedBook> */
    private array $books = [];

    /** @var array<string, int> position in the list, by identity key */
    private array $positions = [];

    public function add(SearchedBook $found): void
    {
        $keys = BookIdentity::keys($found->book->title, $found->book->authors, $found->book->isbn13);
        $position = $this->positionOf($keys);

        if ($position === null) {
            $this->books[] = $found;
            $position = array_key_last($this->books);
        } else {
            $this->books[$position] = new SearchedBook($this->books[$position]->book, $this->books[$position]->searchedGenre ?? $found->searchedGenre);
        }

        foreach ($keys as $key) {
            $this->positions[$key] ??= $position;
        }
    }

    /** @return list<SearchedBook> */
    public function all(): array
    {
        return array_values($this->books);
    }

    /** @param list<string> $keys */
    private function positionOf(array $keys): ?int
    {
        foreach ($keys as $key) {
            if (isset($this->positions[$key])) {
                return $this->positions[$key];
            }
        }

        return null;
    }
}

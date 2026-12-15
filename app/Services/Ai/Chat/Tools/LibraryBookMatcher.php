<?php

namespace App\Services\Ai\Chat\Tools;

use App\Models\Author;
use App\Models\Book;
use Closure;

final class LibraryBookMatcher
{
    /** @return TitleMatch<Book> */
    public function match(string $title, ?string $author): TitleMatch
    {
        $books = Book::query()
            ->with(['authors', 'currentReading'])
            ->whereIn('id', TextMatch::bookIdsWithTitle($title))
            ->orderBy('title')
            ->get();

        return TitleMatcher::match(
            $title,
            $books,
            fn (Book $book): string => $book->title,
            $this->authorFilter($author),
        );
    }

    /** @return Closure(Book): bool|null */
    private function authorFilter(?string $author): ?Closure
    {
        if ($author === null) {
            return null;
        }

        return fn (Book $book): bool => $book->authors->contains(fn (Author $bookAuthor): bool => TextMatch::authorMatches($bookAuthor->name, $author));
    }
}

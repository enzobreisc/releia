<?php

namespace App\Services;

use App\Http\Presenters\BookPresenter;
use App\Models\Author;
use App\Models\Book;

class AuthorIndex
{
    /**
     * @return array{authors: list<array<string, mixed>>, authors_with_read_books: int}
     */
    public function build(): array
    {
        $authors = Author::query()
            ->with(['books' => fn ($query) => $query->with('currentReading')])
            ->has('books')
            ->orderByRaw('name COLLATE NOCASE')
            ->get();

        $rows = $authors->map(fn (Author $author) => $this->row($author));

        return [
            'authors' => array_values($rows->all()),
            'authors_with_read_books' => $rows->where('read', '>', 0)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Author $author): array
    {
        $summary = new AuthorReadingSummary($author->books);
        $lastFinished = $summary->lastFinished();

        return [
            'id' => $author->id,
            'name' => $author->name,
            'owned' => $author->books->count(),
            'read' => $summary->readCount(),
            'pages_read' => $summary->pagesRead(),
            'average_rating' => $summary->averageRating(),
            'last_finished_title' => $lastFinished?->title,
            'last_finished_on' => $lastFinished?->currentReading?->finished_at?->toDateString(),
            'status' => $summary->chipStatus()?->value,
            'books' => $author->books
                ->sortBy([fn (Book $a, Book $b) => AuthorReadingSummary::isRead($b) <=> AuthorReadingSummary::isRead($a), ['title', 'asc']])
                ->map(fn (Book $book) => [
                    'id' => $book->id,
                    'title' => $book->title,
                    'cover_url' => BookPresenter::coverUrl($book),
                    'is_read' => AuthorReadingSummary::isRead($book),
                ])
                ->values()
                ->all(),
        ];
    }
}

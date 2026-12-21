<?php

namespace App\Http\Presenters;

use App\Models\Author;
use App\Models\Book;

final class SearchPresenter
{
    /**
     * @return array{id: int, title: string, authors: string, cover_url: string|null, status_label: string|null, url: string}
     */
    public static function book(Book $book): array
    {
        return [
            'id' => $book->id,
            'title' => $book->title,
            'authors' => $book->authors->pluck('name')->implode(', '),
            'cover_url' => BookPresenter::coverUrl($book),
            'status_label' => $book->currentReading?->status->label(),
            'url' => route('books.show', $book, absolute: false),
        ];
    }

    /**
     * @return array{id: int, name: string, books_count: int, url: string}
     */
    public static function author(Author $author): array
    {
        return [
            'id' => $author->id,
            'name' => $author->name,
            'books_count' => (int) $author->books_count,
            'url' => route('authors.show', $author, absolute: false),
        ];
    }
}

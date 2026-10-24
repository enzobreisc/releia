<?php

namespace App\Http\Controllers;

use App\Http\Presenters\BookPresenter;
use App\Models\Author;
use App\Models\Book;
use App\Services\AuthorIndex;
use App\Services\AuthorService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class AuthorController extends Controller
{
    public function __construct(private readonly AuthorService $authors) {}

    /** Autores da biblioteca, com o que o leitor tem e leu de cada um. */
    public function index(AuthorIndex $index): Response
    {
        return Inertia::render('authors', $index->build());
    }

    /** The author's books in the library, all spellings together. Other works arrive separately (`works`), from the network. */
    public function show(Author $author): Response
    {
        $books = Book::query()
            ->with(['authors', 'currentReading'])
            ->whereHas('authors', fn ($query) => $query->whereIn('authors.id', $this->authors->sameAuthors($author)->pluck('id')))
            ->orderByRaw('published_year IS NULL, published_year')
            ->orderBy('title')
            ->get();

        return Inertia::render('author', [
            'author' => ['id' => $author->id, 'name' => $author->name, 'photo_url' => $author->photoUrl()],
            'books' => $books->map(fn (Book $book) => BookPresenter::spine($book))->values(),
        ]);
    }

    /** The author's works missing from the library; `verified` is false when the author could not be identified. */
    public function works(Author $author): JsonResponse
    {
        return response()->json($this->authors->works($author));
    }
}

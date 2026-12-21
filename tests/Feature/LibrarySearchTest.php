<?php

use App\Enums\ReadingStatus;
use App\Http\Requests\InputLimits;
use App\Models\Author;
use App\Models\Book;
use App\Services\LibrarySearch;

/**
 * @param  list<string>  $authors
 * @param  array<string, mixed>  $attributes
 */
function searchableBook(string $title, array $authors = ['Autor Anônimo'], array $attributes = []): Book
{
    return Book::factory()->withAuthors($authors)->create(['title' => $title, ...$attributes]);
}

it('finds books regardless of accents and case', function () {
    searchableBook('Crime e Castigo', ['Fiódor Dostoiévski']);
    searchableBook('Dom Casmurro', ['Machado de Assis']);

    $this->getJson(route('search', ['q' => 'DOSTOIEVSKI']))
        ->assertOk()
        ->assertJsonCount(1, 'books')
        ->assertJsonPath('books.0.title', 'Crime e Castigo');
});

it('finds books by the words of the title in any order', function () {
    searchableBook('A Hora da Estrela', ['Clarice Lispector']);

    $this->getJson(route('search', ['q' => 'estrela hora']))
        ->assertJsonPath('books.0.title', 'A Hora da Estrela');
});

it('finds a book by its ISBN', function () {
    searchableBook('Torto Arado', ['Itamar Vieira Junior'], ['isbn_13' => '9786580309313']);
    searchableBook('Outro Livro', ['Alguém'], ['isbn_13' => '9788535902778']);

    $this->getJson(route('search', ['q' => '9786580309313']))
        ->assertJsonCount(1, 'books')
        ->assertJsonPath('books.0.title', 'Torto Arado');
});

it('finds authors regardless of accents and counts their books', function () {
    searchableBook('Crime e Castigo', ['Fiódor Dostoiévski']);
    searchableBook('Os Irmãos Karamázov', ['Fiódor Dostoiévski']);

    $this->getJson(route('search', ['q' => 'fiodor dostoievski']))
        ->assertOk()
        ->assertJsonCount(1, 'authors')
        ->assertJsonPath('authors.0.name', 'Fiódor Dostoiévski')
        ->assertJsonPath('authors.0.books_count', 2);
});

it('skips authors who have no books left', function () {
    Author::create(['name' => 'Autora Sem Livros']);

    $this->getJson(route('search', ['q' => 'sem livros']))
        ->assertJsonCount(0, 'authors');
});

it('returns links to the book and author pages', function () {
    $book = searchableBook('Quincas Borba', ['Machado de Assis']);
    $author = $book->authors->first();

    $response = $this->getJson(route('search', ['q' => 'quincas']));

    $response->assertJsonPath('books.0.url', route('books.show', $book, absolute: false));

    $this->getJson(route('search', ['q' => 'machado']))
        ->assertJsonPath('authors.0.url', route('authors.show', $author, absolute: false));
});

it('describes each book with its authors and shelf', function () {
    $book = searchableBook('Quincas Borba', ['Machado de Assis', 'Outro Autor']);
    $book->readings()->create(['status' => ReadingStatus::Reading]);

    $this->getJson(route('search', ['q' => 'quincas']))
        ->assertJsonPath('books.0.id', $book->id)
        ->assertJsonPath('books.0.authors', 'Machado de Assis, Outro Autor')
        ->assertJsonPath('books.0.status_label', ReadingStatus::Reading->label())
        ->assertJsonPath('books.0.cover_url', null);
});

it('returns at most the book limit', function () {
    foreach (range(1, LibrarySearch::BOOK_LIMIT + 3) as $number) {
        searchableBook("Volume $number da coleção");
    }

    $this->getJson(route('search', ['q' => 'coleção']))
        ->assertJsonCount(LibrarySearch::BOOK_LIMIT, 'books');
});

it('returns at most the author limit', function () {
    foreach (range(1, LibrarySearch::AUTHOR_LIMIT + 3) as $number) {
        searchableBook("Livro $number", ["Silva $number"]);
    }

    $this->getJson(route('search', ['q' => 'silva']))
        ->assertJsonCount(LibrarySearch::AUTHOR_LIMIT, 'authors');
});

it('returns nothing for a query shorter than two characters', function () {
    searchableBook('A Hora da Estrela', ['Clarice Lispector']);

    $this->getJson(route('search', ['q' => 'a']))
        ->assertOk()
        ->assertExactJson(['books' => [], 'authors' => []]);
});

it('returns nothing when the query is blank or missing', function () {
    searchableBook('A Hora da Estrela', ['Clarice Lispector']);

    $this->getJson(route('search'))->assertExactJson(['books' => [], 'authors' => []]);
    $this->getJson(route('search', ['q' => '   ']))->assertExactJson(['books' => [], 'authors' => []]);
});

it('returns nothing when no book or author matches', function () {
    searchableBook('A Hora da Estrela', ['Clarice Lispector']);

    $this->getJson(route('search', ['q' => 'zzzz']))
        ->assertExactJson(['books' => [], 'authors' => []]);
});

it('rejects a query longer than the limit', function () {
    $this->getJson(route('search', ['q' => str_repeat('a', InputLimits::SEARCH_QUERY + 1)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('q');
});

it('rejects a query that is not text', function () {
    $this->getJson(route('search', ['q' => ['livro']]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('q');
});

<?php

use App\Enums\BookSource;
use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Services\BookLookup\BookCandidate;
use App\Services\BookLookupService;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

const SCANNED_ISBN = '9788535933390';

beforeEach(fn () => Http::fake(['*' => Http::response('', 404)]));

function scannedCandidate(): BookCandidate
{
    return new BookCandidate(
        title: 'Os Sertões',
        source: BookSource::OpenLibrary,
        isbn13: SCANNED_ISBN,
        authors: ['Euclides da Cunha'],
        pages: 592,
    );
}

function lookupReturns(?BookCandidate $candidate): void
{
    test()->mock(BookLookupService::class)->shouldReceive('findByIsbn')->andReturn($candidate);
}

test('the page waits for a code when none was scanned', function () {
    $this->get(route('quick-log.add'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('quick-log-add')
            ->where('outcome', 'waiting')
            ->where('candidate', null)
            ->where('added', []));
});

test('a scanned code that is not an ISBN is reported as invalid', function () {
    $this->get(route('quick-log.add', ['isbn' => '123']))
        ->assertInertia(fn (Assert $page) => $page->where('outcome', 'invalid'));
});

test('a scanned ISBN found in the lookup sends the book to confirm', function () {
    lookupReturns(scannedCandidate());

    $this->get(route('quick-log.add', ['isbn' => '978-85-359-3339-0']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('outcome', 'found')
            ->where('isbn', SCANNED_ISBN)
            ->where('candidate.title', 'Os Sertões')
            ->where('candidate.pages', 592));
});

test('a scanned ISBN the lookup does not know asks for the basics', function () {
    lookupReturns(null);

    $this->get(route('quick-log.add', ['isbn' => SCANNED_ISBN]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('outcome', 'unknown')
            ->where('isbn', SCANNED_ISBN)
            ->where('candidate', null));
});

test('a scanned ISBN already in the library reports the book without looking it up', function () {
    $book = Book::factory()->withAuthors(['Machado de Assis'])->create(['title' => 'Dom Casmurro', 'isbn_13' => SCANNED_ISBN]);
    test()->mock(BookLookupService::class)->shouldNotReceive('findByIsbn');

    $this->get(route('quick-log.add', ['isbn' => SCANNED_ISBN]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('outcome', 'owned')
            ->where('owned.id', $book->id)
            ->where('owned.title', 'Dom Casmurro'));
});

test('confirming a scanned book adds it with the chosen status and lists it in the round', function () {
    $this->post(route('quick-log.add.store'), [
        'title' => 'Os Sertões',
        'authors' => 'Euclides da Cunha',
        'isbn_13' => SCANNED_ISBN,
        'status' => ReadingStatus::WantToRead->value,
    ])->assertRedirect(route('quick-log.add'));

    $book = Book::query()->where('isbn_13', SCANNED_ISBN)->firstOrFail();

    expect($book->currentReading?->status)->toBe(ReadingStatus::WantToRead);

    $this->get(route('quick-log.add'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('added', 1)
            ->where('added.0.id', $book->id)
            ->where('added.0.status_label', 'Quero ler'));
});

test('the round lists the newest book first', function () {
    foreach (['9788535933390', '9788573263107'] as $index => $isbn) {
        $this->post(route('quick-log.add.store'), ['title' => "Livro $index", 'isbn_13' => $isbn, 'status' => 'want_to_read']);
    }

    $this->get(route('quick-log.add'))
        ->assertInertia(fn (Assert $page) => $page->where('added.0.title', 'Livro 1')->where('added.1.title', 'Livro 0'));
});

test('a book read before the app is added without a finish date', function () {
    $this->post(route('quick-log.add.store'), [
        'title' => 'Duna',
        'isbn_13' => SCANNED_ISBN,
        'status' => ReadingStatus::Read->value,
        'undated' => true,
    ]);

    $reading = Book::query()->where('isbn_13', SCANNED_ISBN)->firstOrFail()->currentReading;

    expect($reading?->status)->toBe(ReadingStatus::Read)
        ->and($reading?->finished_at)->toBeNull();
});

test('a book already in the library is not added twice', function () {
    Book::factory()->create(['isbn_13' => SCANNED_ISBN]);

    $this->post(route('quick-log.add.store'), ['title' => 'Outro', 'isbn_13' => SCANNED_ISBN, 'status' => 'want_to_read'])
        ->assertSessionHasErrors('isbn_13');

    expect(Book::query()->where('isbn_13', SCANNED_ISBN)->count())->toBe(1);
});

test('a book without a title is not added', function () {
    $this->post(route('quick-log.add.store'), ['status' => 'want_to_read'])->assertSessionHasErrors('title');
});

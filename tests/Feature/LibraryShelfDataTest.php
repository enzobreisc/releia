<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\Reading;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2026-12-05 10:00:00');
});

test('each book sends its page, percent, year and spine color', function () {
    $book = Book::factory()->withAuthors(['Clarice Lispector'])->create([
        'pages' => 200,
        'published_year' => 1977,
        'spine_color' => '#c82828',
    ]);
    Reading::factory()->for($book)->create([
        'status' => ReadingStatus::Read,
        'current_page' => 200,
        'started_at' => '2026-03-01',
        'finished_at' => '2026-03-10',
    ]);

    $this->get(route('library.index'))->assertInertia(fn (Assert $page) => $page
        ->where('books.0.current_page', 200)
        ->where('books.0.percent', 100)
        ->where('books.0.published_year', 1977)
        ->where('books.0.spine_color', '#c82828')
        ->where('books.0.shelf_year', 2026));
});

test('a book not read has no shelf year', function () {
    $book = Book::factory()->create(['pages' => 100]);
    Reading::factory()->for($book)->create(['status' => ReadingStatus::Reading, 'current_page' => 56]);

    $this->get(route('library.index'))->assertInertia(fn (Assert $page) => $page
        ->where('books.0.current_page', 56)
        ->where('books.0.percent', 56)
        ->where('books.0.shelf_year', null)
        ->where('books.0.spine_color', null));
});

test('the percent is unknown when the book has no page count', function () {
    $book = Book::factory()->create(['pages' => null]);
    Reading::factory()->for($book)->create(['status' => ReadingStatus::Reading, 'current_page' => 30]);

    $this->get(route('library.index'))->assertInertia(fn (Assert $page) => $page
        ->where('books.0.percent', null));
});

test('the library sends every book in progress and the total pages, whatever the filter', function () {
    $reading = Book::factory()->withAuthors(['Clarice Lispector'])->create(['pages' => 100]);
    Reading::factory()->for($reading)->create(['status' => ReadingStatus::Reading, 'current_page' => 40]);
    $finished = Book::factory()->create(['pages' => 200]);
    Reading::factory()->for($finished)->create(['status' => ReadingStatus::Read, 'current_page' => 200]);
    Book::factory()->create(['pages' => null]);

    $this->get(route('library.index', ['shelf' => ReadingStatus::Read->value]))->assertInertia(fn (Assert $page) => $page
        ->has('books', 1)
        ->has('in_progress', 1)
        ->where('in_progress.0.book_id', $reading->id)
        ->where('total_pages', 300));
});

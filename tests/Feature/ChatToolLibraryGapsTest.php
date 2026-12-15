<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Services\Ai\Chat\Tools\LibraryGapsTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use Illuminate\Support\Carbon;

afterEach(fn () => Carbon::setTestNow());

function libraryGapsResult(): array
{
    return (new LibraryGapsTool)->run(new ToolArguments([]));
}

function genreBook(?string $genre): Book
{
    return Book::factory()->withAuthors(['Autora de gênero'])->create(['genre' => $genre]);
}

function waitingBookSince(string $title, string $createdAt): Book
{
    Carbon::setTestNow($createdAt);
    $book = Book::factory()->withAuthors(['Autora'])->create(['title' => $title]);
    $book->readings()->create(['status' => ReadingStatus::WantToRead]);

    return $book;
}

test('authors with one book are listed and each co-author counts', function () {
    Book::factory()->withAuthors(['Autora Única'])->create(['title' => 'Livro X', 'genre' => 'Romance']);
    Book::factory()->withAuthors(['Autora Dupla'])->create(['title' => 'Livro Y', 'genre' => 'Romance']);
    Book::factory()->withAuthors(['Autora Dupla'])->create(['title' => 'Livro Z', 'genre' => 'Romance']);
    Book::factory()->withAuthors(['Coautor A', 'Coautor B'])->create(['title' => 'Coautoria', 'genre' => 'Romance']);

    expect(libraryGapsResult()['authors_with_single_book'])->toBe([
        'total' => 3,
        'list' => [
            ['author' => 'Autora Única', 'title' => 'Livro X'],
            ['author' => 'Coautor A', 'title' => 'Coautoria'],
            ['author' => 'Coautor B', 'title' => 'Coautoria'],
        ],
    ]);
});

test('the authors with one book are capped at ten, ordered by name', function () {
    foreach (range(1, 11) as $number) {
        Book::factory()->withAuthors(['Autor '.str_pad((string) $number, 2, '0', STR_PAD_LEFT)])->create(['genre' => 'Romance']);
    }

    $singleBook = libraryGapsResult()['authors_with_single_book'];

    expect($singleBook['total'])->toBe(11)
        ->and($singleBook['list'])->toHaveCount(10)
        ->and($singleBook['list'][0]['author'])->toBe('Autor 01');
});

test('genres with at most two books are underrepresented, from the fewest books', function () {
    genreBook('Romance');
    genreBook('Romance');
    genreBook('Romance');
    genreBook('Tecnologia');
    genreBook('Tecnologia');
    genreBook('Terror');
    genreBook('Ficção');

    expect(libraryGapsResult()['underrepresented_genres'])->toBe([
        'threshold' => 2,
        'list' => [
            ['genre' => 'Ficção', 'books' => 1],
            ['genre' => 'Terror', 'books' => 1],
            ['genre' => 'Tecnologia', 'books' => 2],
        ],
        'largest_genre' => ['genre' => 'Romance', 'books' => 3],
    ]);
});

test('books without a genre are left out of the genre gaps', function () {
    genreBook(null);
    genreBook('');
    genreBook('Romance');

    expect(libraryGapsResult()['underrepresented_genres'])->toMatchArray([
        'list' => [['genre' => 'Romance', 'books' => 1]],
        'largest_genre' => ['genre' => 'Romance', 'books' => 1],
    ]);
});

test('the underrepresented genres are capped at ten', function () {
    foreach (range(1, 11) as $number) {
        genreBook("Gênero {$number}");
    }

    expect(libraryGapsResult()['underrepresented_genres']['list'])->toHaveCount(10);
});

test('want-to-read books are stalled by how long their current reading has waited', function () {
    Carbon::setTestNow('2026-11-01 00:00:00');
    $waitingLonger = Book::factory()->withAuthors(['Autora Antiga'])->create(['title' => 'Antigo', 'genre' => 'Romance']);
    $waitingLonger->readings()->create(['status' => ReadingStatus::WantToRead]);

    Carbon::setTestNow('2026-12-01 00:00:00');
    $waitingLess = Book::factory()->withAuthors(['Autora Recente'])->create(['title' => 'Recente', 'genre' => 'Romance']);
    $waitingLess->readings()->create(['status' => ReadingStatus::WantToRead]);

    Carbon::setTestNow('2026-12-15 10:00:00');

    expect(libraryGapsResult()['stalled_want_to_read'])->toBe([
        'total' => 2,
        'list' => [
            ['title' => 'Antigo', 'authors' => ['Autora Antiga'], 'waiting_days' => 44],
            ['title' => 'Recente', 'authors' => ['Autora Recente'], 'waiting_days' => 14],
        ],
    ]);
});

test('a reread whose current reading is read is not stalled', function () {
    Carbon::setTestNow('2026-11-01 00:00:00');
    $reread = Book::factory()->withAuthors(['Autora'])->create(['title' => 'Releitura', 'genre' => 'Romance']);
    $reread->readings()->create(['status' => ReadingStatus::WantToRead]);
    $reread->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2026-11-20']);

    Carbon::setTestNow('2026-12-15 10:00:00');

    expect(libraryGapsResult()['stalled_want_to_read'])->toBe(['total' => 0, 'list' => []]);
});

test('the stalled list shows the five oldest while the total counts all', function () {
    foreach (range(1, 6) as $day) {
        waitingBookSince("Fila {$day}", "2026-12-0{$day} 00:00:00");
    }

    Carbon::setTestNow('2026-12-15 10:00:00');
    $stalled = libraryGapsResult()['stalled_want_to_read'];

    expect($stalled['total'])->toBe(6)
        ->and($stalled['list'])->toHaveCount(5)
        ->and($stalled['list'][0]['title'])->toBe('Fila 1');
});

test('an empty library gives empty gaps and no largest genre', function () {
    expect(libraryGapsResult())->toBe([
        'authors_with_single_book' => ['total' => 0, 'list' => []],
        'underrepresented_genres' => ['threshold' => 2, 'list' => [], 'largest_genre' => null],
        'stalled_want_to_read' => ['total' => 0, 'list' => []],
    ]);
});

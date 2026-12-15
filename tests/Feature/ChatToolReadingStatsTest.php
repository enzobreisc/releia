<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Services\Ai\Chat\Tools\ReadingStatsTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use Illuminate\Support\Carbon;

afterEach(fn () => Carbon::setTestNow());

function statsResult(array $arguments = []): array
{
    return (new ReadingStatsTool)->run(new ToolArguments($arguments));
}

function finishedStatsBook(string $title, string $author, string $finishedAt, ?int $pages = null): Book
{
    $book = Book::factory()->withAuthors([$author])->create(['title' => $title, 'pages' => $pages]);
    $book->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => $finishedAt]);

    return $book;
}

test('the average rating uses only the current reading of each book', function () {
    $reread = Book::factory()->withAuthors(['Autora A'])->create();
    $reread->readings()->create(['status' => ReadingStatus::Read, 'rating' => 1]);
    $reread->readings()->create(['status' => ReadingStatus::Read, 'rating' => 5]);
    ratedBook('Avaliado', 'Autor B', 3);
    Book::factory()->withAuthors(['Autor C'])->create()->readings()->create(['status' => ReadingStatus::WantToRead]);

    expect(statsResult()['average_rating'])->toBe(4.0);
});

test('the average rating is null when no current reading has a rating', function () {
    Book::factory()->withAuthors(['Autor'])->create()->readings()->create(['status' => ReadingStatus::WantToRead]);

    expect(statsResult()['average_rating'])->toBeNull();
});

test('books are counted by the status of their current reading', function () {
    $reread = Book::factory()->withAuthors(['Autora'])->create();
    $reread->readings()->create(['status' => ReadingStatus::Read]);
    $reread->readings()->create(['status' => ReadingStatus::Abandoned]);
    ratedBook('Lido', 'Autor', 4);
    Book::factory()->withAuthors(['Autor'])->create()->readings()->create(['status' => ReadingStatus::WantToRead]);

    expect(statsResult())->toMatchArray([
        'books_total' => 3,
        'readings_by_status' => ['abandoned' => 1, 'read' => 1, 'want_to_read' => 1],
    ]);
});

test('a re-read counts once in the finished books of its year', function () {
    $reread = Book::factory()->withAuthors(['Autora'])->create(['title' => 'Releitura']);
    $reread->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2021-02-01']);
    $reread->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2021-05-01']);

    expect(statsResult(['year' => 2021])['finished_in_year']['books'])->toBe(1);
});

test('the year summary counts pages and books by month', function () {
    finishedStatsBook('Janeiro', 'Autor', '2025-03-10', 100);
    finishedStatsBook('Março', 'Autor', '2025-03-20', 200);
    finishedStatsBook('Julho sem páginas', 'Autor', '2025-07-01');
    finishedStatsBook('Ano anterior', 'Autor', '2024-12-31', 999);

    expect(statsResult(['year' => 2025])['finished_in_year'])->toBe([
        'year' => 2025,
        'books' => 3,
        'pages' => 300,
        'by_month' => ['03' => 2, '07' => 1],
    ]);
});

test('the year defaults to the current year', function () {
    Carbon::setTestNow('2026-08-01 10:00:00');
    finishedStatsBook('Este ano', 'Autor', '2026-02-14', 150);

    expect(statsResult()['finished_in_year'])->toMatchArray(['year' => 2026, 'books' => 1, 'pages' => 150]);
});

test('the definition sends month and list questions to the library search', function () {
    $description = (new ReadingStatsTool)->definition()->description;

    expect($description)->toContain('nunca lista livros')
        ->and($description)->toContain('use search_library');
});

test('the most read authors are the top three by finished books', function () {
    finishedStatsBook('Livro 1', 'Clarice Lispector', '2020-01-01');
    finishedStatsBook('Livro 2', 'Clarice Lispector', '2020-02-01');
    finishedStatsBook('Livro 3', 'Virginia Woolf', '2020-03-01');
    finishedStatsBook('Livro 4', 'Virginia Woolf', '2020-04-01');
    finishedStatsBook('Livro 5', 'Machado de Assis', '2020-05-01');
    finishedStatsBook('Livro 6', 'Émile Zola', '2020-06-01');

    expect(statsResult()['most_read_authors'])->toBe([
        ['author' => 'Clarice Lispector', 'books_read' => 2],
        ['author' => 'Virginia Woolf', 'books_read' => 2],
        ['author' => 'Machado de Assis', 'books_read' => 1],
    ]);
});

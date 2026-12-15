<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Services\Ai\Chat\Tools\SearchLibraryTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

afterEach(fn () => Carbon::setTestNow());

function searchLibrary(array $arguments): array
{
    return (new SearchLibraryTool)->run(new ToolArguments($arguments));
}

function titlesOf(array $result): array
{
    return array_column($result['books'], 'title');
}

test('an author matches without accents or case', function () {
    ratedBook('Crime e castigo', 'Fiódor Dostoiévski', 5);
    ratedBook('A hora da estrela', 'Clarice Lispector', 4);

    $result = searchLibrary(['author' => 'dostoievski']);

    expect($result['total'])->toBe(1)
        ->and(titlesOf($result))->toBe(['Crime e castigo']);
});

test('a title matches without accents or case', function () {
    ratedBook('Ação e reflexão', 'Autora Teste', 3);
    ratedBook('Outro livro', 'Autor Teste', 3);

    expect(titlesOf(searchLibrary(['title' => 'acao e reflexao'])))->toBe(['Ação e reflexão']);
});

test('a genre matches without accents or case', function () {
    ratedBook('Romance um', 'Autora A', 4, genre: 'Ficção');
    ratedBook('Manual', 'Autor B', 4, genre: 'Tecnologia');

    expect(titlesOf(searchLibrary(['genre' => 'FICCAO'])))->toBe(['Romance um']);
});

test('a re-read book is judged by its latest reading', function () {
    $book = Book::factory()->withAuthors(['Autora Releitura'])->create(['title' => 'Releitura']);
    $book->readings()->create(['status' => ReadingStatus::Read, 'rating' => 5, 'finished_at' => '2020-01-10']);
    $book->readings()->create(['status' => ReadingStatus::WantToRead]);

    expect(searchLibrary(['status' => 'want_to_read'])['total'])->toBe(1)
        ->and(searchLibrary(['status' => 'read'])['total'])->toBe(0);
});

test('the status filter keeps only books on that shelf', function () {
    ratedBook('Lido', 'Autor', 4);
    Book::factory()->withAuthors(['Autor'])->create(['title' => 'Na fila'])
        ->readings()->create(['status' => ReadingStatus::WantToRead]);

    $result = searchLibrary(['status' => 'want_to_read']);

    expect(titlesOf($result))->toBe(['Na fila']);
});

test('the rating range keeps only books whose latest rating is inside it', function () {
    ratedBook('Dois', 'Autor', 2);
    ratedBook('Quatro', 'Autor', 4);
    ratedBook('Cinco', 'Autor', 5);

    expect(titlesOf(searchLibrary(['min_rating' => 4])))->toEqualCanonicalizing(['Quatro', 'Cinco'])
        ->and(titlesOf(searchLibrary(['min_rating' => 4, 'max_rating' => 4])))->toBe(['Quatro']);
});

test('the maximum pages keeps only books with at most that many pages', function () {
    Book::factory()->withAuthors(['Autor'])->create(['title' => 'Curto', 'pages' => 120]);
    Book::factory()->withAuthors(['Autor'])->create(['title' => 'Longo', 'pages' => 600]);

    expect(titlesOf(searchLibrary(['max_pages' => 300])))->toBe(['Curto']);
});

test('a finished month alone uses the current year', function () {
    Carbon::setTestNow('2026-06-15 12:00:00');
    ratedBook('Este ano', 'Autor', 4);
    $book = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Ano passado']);
    $book->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2025-03-10']);
    $current = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Março atual']);
    $current->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2026-03-10']);

    expect(titlesOf(searchLibrary(['finished_month' => 3])))->toBe(['Março atual']);
});

test('a finished year alone filters the whole year', function () {
    $earlier = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Começo']);
    $earlier->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2024-12-31']);
    $inside = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Fim']);
    $inside->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2025-12-31']);

    expect(titlesOf(searchLibrary(['finished_year' => 2025])))->toBe(['Fim']);
});

test('a finished month with its year keeps only the books whose latest reading finished in that month', function () {
    $firstDay = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Primeiro dia']);
    $firstDay->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2026-11-01 00:00:00']);
    $lastDay = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Último dia']);
    $lastDay->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2026-11-30 23:59:59']);
    $endOfOctober = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Fim de outubro']);
    $endOfOctober->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2026-10-31']);
    $startOfDecember = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Início de dezembro']);
    $startOfDecember->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2026-12-01']);
    $lastYear = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Novembro do ano passado']);
    $lastYear->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2025-11-15']);
    $reread = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Releitura em outubro']);
    $reread->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2026-11-10']);
    $reread->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2026-10-05']);

    expect(titlesOf(searchLibrary(['finished_month' => 11, 'finished_year' => 2026])))
        ->toEqualCanonicalizing(['Primeiro dia', 'Último dia']);
});

test('a finished month without a status matches books that finished in it on any shelf', function () {
    $abandoned = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Abandonado em novembro']);
    $abandoned->readings()->create(['status' => ReadingStatus::Abandoned, 'finished_at' => '2026-11-12']);

    expect(titlesOf(searchLibrary(['finished_month' => 11, 'finished_year' => 2026])))->toBe(['Abandonado em novembro']);
});

test('the pages sort puts the longest book first', function () {
    Book::factory()->withAuthors(['Autor'])->create(['title' => 'Médio', 'pages' => 300]);
    Book::factory()->withAuthors(['Autor'])->create(['title' => 'Grosso', 'pages' => 900]);
    Book::factory()->withAuthors(['Autor'])->create(['title' => 'Fino', 'pages' => 90]);

    expect(titlesOf(searchLibrary(['sort' => 'pages'])))->toBe(['Grosso', 'Médio', 'Fino']);
});

test('the shortest pages sort puts the shortest book first', function () {
    Book::factory()->withAuthors(['Autor'])->create(['title' => 'Médio', 'pages' => 300]);
    Book::factory()->withAuthors(['Autor'])->create(['title' => 'Grosso', 'pages' => 900]);
    Book::factory()->withAuthors(['Autor'])->create(['title' => 'Fino', 'pages' => 90]);

    expect(titlesOf(searchLibrary(['sort' => 'pages_asc'])))->toBe(['Fino', 'Médio', 'Grosso']);
});

test('a finished book reports its start date and how many days it took', function () {
    $book = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Terminado']);
    $book->readings()->create(['status' => ReadingStatus::Read, 'started_at' => '2026-02-01', 'finished_at' => '2026-03-02']);

    $summary = searchLibrary(['title' => 'Terminado'])['books'][0];

    expect($summary['started_at'])->toBe('2026-02-01')
        ->and($summary['days_to_finish'])->toBe(29);
});

test('a book without a start date has no days to finish', function () {
    $book = Book::factory()->withAuthors(['Autor'])->create(['title' => 'Sem início']);
    $book->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2026-03-02']);

    expect(searchLibrary(['title' => 'Sem início'])['books'][0])->not->toHaveKey('days_to_finish');
});

test('the limit is capped at fifty while the total counts every match', function () {
    Book::factory()->count(55)->create();

    $result = searchLibrary(['limit' => 80]);

    expect($result['total'])->toBe(55)
        ->and($result['books'])->toHaveCount(50);
});

test('the definition tells the model to check a single book with title and to never take a topic as author', function () {
    $definition = (new SearchLibraryTool)->definition();

    expect($definition->description)->toContain('use title')
        ->and($definition->description)->toContain('finished_month/finished_year')
        ->and($definition->properties['author']['description'])->toContain('um tema como filosofia nunca é autor');
});

test('the default limit is thirty books', function () {
    Book::factory()->count(35)->create();

    $result = searchLibrary([]);

    expect($result['total'])->toBe(35)
        ->and($result['books'])->toHaveCount(30);
});

test('arguments of the wrong type are ignored instead of filtering', function () {
    ratedBook('Um', 'Autora', 4);
    ratedBook('Dois', 'Autor', 2);

    $result = searchLibrary([
        'author' => ['Autora'],
        'status' => 5,
        'min_rating' => 'quatro',
        'sort' => ['pages'],
    ]);

    expect($result['total'])->toBe(2);
});

test('the number of queries does not grow with the number of books', function () {
    $queriesFor = function (): int {
        $count = 0;
        DB::listen(function () use (&$count) {
            $count++;
        });

        searchLibrary(['status' => 'read', 'sort' => 'rating']);

        return $count;
    };

    foreach (range(1, 3) as $index) {
        ratedBook("Livro {$index}", "Autor {$index}", 3);
    }
    $smallLibrary = $queriesFor();

    foreach (range(4, 12) as $index) {
        ratedBook("Livro {$index}", "Autor {$index}", 3);
    }
    $largeLibrary = $queriesFor();

    expect($largeLibrary)->toBe($smallLibrary);
});

test('an author written with a transliterated spelling matches the stored name', function () {
    ratedBook('Crime e castigo', 'Fiódor Dostoiévski', 5);
    ratedBook('Guerra e paz', 'Liev Tolstói', 5);

    expect(titlesOf(searchLibrary(['author' => 'Dostoevsky'])))->toBe(['Crime e castigo'])
        ->and(titlesOf(searchLibrary(['author' => 'Dostoyevsky'])))->toBe(['Crime e castigo'])
        ->and(titlesOf(searchLibrary(['author' => 'Tolstoy'])))->toBe(['Guerra e paz']);
});

test('an author name unrelated to the stored one does not match', function () {
    ratedBook('O retrato de Dorian Gray', 'Oscar Wilde', 4);

    expect(searchLibrary(['author' => 'Orwell'])['total'])->toBe(0);
});

test('a three letter author term only matches by containment', function () {
    ratedBook('Livro', 'Eli Stone', 4);

    expect(searchLibrary(['author' => 'Ely'])['total'])->toBe(0)
        ->and(searchLibrary(['author' => 'Eli'])['total'])->toBe(1);
});

test('a matched author keeps the result shape without suggestions', function () {
    ratedBook('Crime e castigo', 'Fiódor Dostoiévski', 5);

    expect(searchLibrary(['author' => 'Dostoevsky']))->toHaveKeys(['total', 'books'])
        ->not->toHaveKey('did_you_mean')
        ->not->toHaveKey('say');
});

test('a near miss on an author name suggests the library name to try', function () {
    ratedBook('Hora da estrela', 'Clarice Lispector', 4);

    expect(searchLibrary(['author' => 'Lipsector']))
        ->toMatchArray([
            'total' => 0,
            'books' => [],
            'did_you_mean' => ['Clarice Lispector'],
            'say' => 'Nenhum autor da biblioteca corresponde a "Lipsector".',
            'note' => 'Se houver nomes em did_you_mean, tente um deles com search_library; senão diga que não há esse autor na biblioteca.',
        ]);
});

test('a far miss on an author name suggests nobody and says the author is absent', function () {
    ratedBook('Hora da estrela', 'Clarice Lispector', 4);

    expect(searchLibrary(['author' => 'Orwell']))
        ->toMatchArray(['total' => 0, 'did_you_mean' => [], 'say' => 'Não há esse autor na biblioteca.'])
        ->not->toHaveKey('note');
});

test('the suggestions do not appear when the author is in the library but the other filters remove every book', function () {
    ratedBook('Hora da estrela', 'Clarice Lispector', 4);

    expect(searchLibrary(['author' => 'Lispector', 'min_rating' => 5]))
        ->toBe(['total' => 0, 'books' => []]);
});

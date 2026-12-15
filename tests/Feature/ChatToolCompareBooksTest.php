<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Services\Ai\Chat\Tools\CompareBooksTool;
use App\Services\Ai\Chat\Tools\ToolArguments;

function compareBooksResult(array $arguments): array
{
    return app(CompareBooksTool::class)->run(new ToolArguments($arguments));
}

/** @param  array<string, mixed>  $reading */
function comparedBook(string $title, string $author, array $attributes = [], array $reading = []): Book
{
    $book = Book::factory()->withAuthors([$author])->create([
        'title' => $title,
        'pages' => null,
        'published_year' => null,
        'publisher' => null,
        'genre' => null,
        ...$attributes,
    ]);

    if ($reading !== []) {
        $book->readings()->create($reading);
    }

    return $book;
}

test('the comparison lists both books and the differences the tool computes', function () {
    comparedBook('Longo', 'Autora A', ['pages' => 500, 'published_year' => 2000, 'publisher' => 'Editora A'], [
        'status' => ReadingStatus::Read, 'rating' => 4, 'started_at' => '2024-01-01', 'finished_at' => '2024-01-11',
    ]);
    comparedBook('Curto', 'Autor B', ['pages' => 200, 'published_year' => 2020, 'publisher' => 'Editora B'], [
        'status' => ReadingStatus::Read, 'rating' => 5, 'started_at' => '2024-02-01', 'finished_at' => '2024-02-04',
    ]);

    $result = compareBooksResult(['title_a' => 'Longo', 'title_b' => 'Curto']);

    expect($result['status'])->toBe('ok')
        ->and($result['books'][0])->toMatchArray([
            'title' => 'Longo', 'authors' => ['Autora A'], 'pages' => 500, 'year' => 2000,
            'publisher' => 'Editora A', 'rating' => 4, 'status' => 'read', 'reading_days' => 10,
        ])
        ->and($result['books'][1])->toMatchArray(['title' => 'Curto', 'reading_days' => 3])
        ->and($result['differences'])->toBe([
            'pages' => ['longer' => 'Longo', 'by' => 300],
            'rating' => ['higher' => 'Curto', 'by' => 1],
            'reading_days' => ['faster' => 'Curto', 'by' => 7],
            'year' => ['newer' => 'Curto', 'by' => 20],
        ]);
});

test('a tie in a difference gives no winner', function () {
    comparedBook('Primeiro', 'Autor A', ['pages' => 300]);
    comparedBook('Segundo', 'Autor B', ['pages' => 300]);

    expect(compareBooksResult(['title_a' => 'Primeiro', 'title_b' => 'Segundo'])['differences']['pages'])
        ->toBe(['longer' => null, 'by' => 0]);
});

test('a difference is null when either book lacks the data', function () {
    comparedBook('Sem dados', 'Autor A');
    comparedBook('Com dados', 'Autor B', ['pages' => 300, 'published_year' => 2010], [
        'status' => ReadingStatus::Read, 'rating' => 4, 'started_at' => '2024-01-01', 'finished_at' => '2024-01-05',
    ]);

    expect(compareBooksResult(['title_a' => 'Sem dados', 'title_b' => 'Com dados'])['differences'])
        ->toBe(['pages' => null, 'rating' => null, 'reading_days' => null, 'year' => null]);
});

test('reading days stay null while the book is still being read', function () {
    comparedBook('Em andamento', 'Autor A', [], [
        'status' => ReadingStatus::Reading, 'started_at' => '2024-01-01',
    ]);
    comparedBook('Terminado', 'Autor B', [], [
        'status' => ReadingStatus::Read, 'started_at' => '2024-01-01', 'finished_at' => '2024-01-05',
    ]);

    $result = compareBooksResult(['title_a' => 'Em andamento', 'title_b' => 'Terminado']);

    expect($result['books'][0]['reading_days'])->toBeNull()
        ->and($result['differences']['reading_days'])->toBeNull();
});

test('a book that is not in the library is reported as not found', function () {
    comparedBook('Curto', 'Autor B');

    expect(compareBooksResult(['title_a' => 'Inexistente', 'title_b' => 'Curto']))
        ->toBe(['status' => 'not_found', 'say' => 'Não achei "Inexistente" na biblioteca.']);
});

test('a title shared by several books asks which one is meant', function () {
    comparedBook('Dom Casmurro', 'Machado de Assis');
    comparedBook('Dom Casmurro', 'Outro Autor');
    comparedBook('Curto', 'Autor B');

    expect(compareBooksResult(['title_a' => 'Dom Casmurro', 'title_b' => 'Curto']))
        ->toMatchArray([
            'status' => 'ambiguous',
            'matches' => ['Dom Casmurro', 'Dom Casmurro'],
            'say' => 'Há mais de um livro com esse nome: Dom Casmurro; Dom Casmurro. Qual deles?',
        ]);
});

test('the author narrows a title shared by several books', function () {
    comparedBook('Dom Casmurro', 'Machado de Assis', ['pages' => 256]);
    comparedBook('Dom Casmurro', 'Outro Autor', ['pages' => 100]);
    comparedBook('Curto', 'Autor B', ['pages' => 50]);

    $result = compareBooksResult(['title_a' => 'Dom Casmurro', 'author_a' => 'Machado', 'title_b' => 'Curto']);

    expect($result['status'])->toBe('ok')
        ->and($result['books'][0]['authors'])->toBe(['Machado de Assis'])
        ->and($result['differences']['pages'])->toBe(['longer' => 'Dom Casmurro', 'by' => 206]);
});

test('the same book on both sides is refused', function () {
    comparedBook('Longo', 'Autora A');

    expect(compareBooksResult(['title_a' => 'Longo', 'title_b' => 'longo']))
        ->toBe(['status' => 'invalid', 'say' => 'Os dois nomes são o mesmo livro.']);
});

test('blank or missing titles ask which two books are meant', function () {
    comparedBook('Curto', 'Autor B');

    expect(compareBooksResult(['title_a' => '   ', 'title_b' => ''])['status'])->toBe('invalid')
        ->and(compareBooksResult(['title_b' => 'Curto']))->toBe(['status' => 'invalid', 'say' => 'Diga quais são os dois livros.']);
});

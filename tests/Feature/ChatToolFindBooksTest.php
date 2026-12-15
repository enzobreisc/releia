<?php

use App\Services\Ai\Chat\Tools\FindBooksTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function findBooks(array $arguments): array
{
    return app(FindBooksTool::class)->run(new ToolArguments($arguments));
}

function titlesFound(array $result): array
{
    return array_column($result['books'], 'title');
}

/** A valid ISBN-13 of a Brazilian edition, for search fixtures built in the test. */
function brazilianIsbn(int $index): string
{
    $base = sprintf('97885%07d', $index);
    $sum = 0;

    foreach (str_split($base) as $position => $digit) {
        $sum += (int) $digit * ($position % 2 === 0 ? 1 : 3);
    }

    return $base.((10 - $sum % 10) % 10);
}

/** @return list<array<string, mixed>> */
function portugueseWorkDocs(int $count): array
{
    return array_map(fn (int $index) => [
        'title' => "Romance {$index}",
        'author_name' => ['Autora Fictícia'],
        'isbn' => [brazilianIsbn($index)],
        'number_of_pages_median' => 200,
        'first_publish_year' => 2001,
    ], range(1, $count));
}

test('the definition sends checks on the user\'s own books to search_library', function () {
    $description = app(FindBooksTool::class)->definition()->description;

    expect($description)->toContain('quantas páginas tem um livro da biblioteca')
        ->and($description)->toContain('use search_library antes');
});

test('busca por autor traz só livros que o autor escreveu, em edições brasileiras', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response(apiFixture('open-library/search-author-itamar-vieira.json'))]);

    $result = findBooks(['author' => 'Itamar Vieira Junior']);

    expect($result['unavailable'])->toBeFalse()
        ->and(titlesFound($result))->toBe(['Torto Arado', 'Doramar ou a Odisseia', 'Salvar o fogo', 'Coração sem medo'])
        ->and($result['total'])->toBe(4)
        ->and($result['books'][0])->toBe([
            'title' => 'Torto Arado',
            'authors' => ['Itamar Vieira Junior'],
            'year' => 2019,
            'pages' => 280,
            'isbn' => '9786580309313',
        ]);
    Http::assertSent(fn (Request $request) => $request['author'] === 'Itamar Vieira Junior' && $request['language'] === 'por');
});

test('busca por texto livre pede o assunto ao Open Library, em português', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response(['docs' => []])]);

    findBooks(['query' => 'realismo mágico']);

    Http::assertSent(fn (Request $request) => $request['q'] === 'realismo mágico' && ! isset($request['author']));
});

test('livros que o usuário já tem não voltam, pelo ISBN ou pelo título e autor', function () {
    ratedBook('Título diferente', 'Outra Pessoa', 4, isbn: '9786556921464');
    ratedBook('Torto Arado', 'Itamar Vieira Junior', 5);
    Http::fake(['openlibrary.org/search.json*' => Http::response(apiFixture('open-library/search-author-itamar-vieira.json'))]);

    expect(titlesFound(findBooks(['author' => 'Itamar Vieira Junior'])))->toBe(['Salvar o fogo', 'Coração sem medo']);
});

test('com max_pages só entram livros com número de páginas conhecido até o limite', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response(apiFixture('open-library/search-author-itamar-vieira.json'))]);

    $result = findBooks(['author' => 'Itamar Vieira Junior', 'max_pages' => 300]);

    expect(titlesFound($result))->toBe(['Torto Arado']);
});

test('um max_pages que não é número é ignorado e nenhum livro some', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response(apiFixture('open-library/search-author-itamar-vieira.json'))]);

    expect(findBooks(['author' => 'Itamar Vieira Junior', 'max_pages' => 'curtos']))->toMatchArray(['total' => 4]);
});

test('o limite padrão é 8 e nunca passa de 15 livros', function (?int $requested, int $expected) {
    Http::fake(['openlibrary.org/search.json*' => Http::response(['docs' => portugueseWorkDocs(20)])]);

    $arguments = ['query' => 'romance'] + ($requested === null ? [] : ['limit' => $requested]);
    $result = findBooks($arguments);

    expect($result['books'])->toHaveCount($expected)
        ->and($result['total'])->toBe(20);
})->with([
    'padrão' => [null, 8],
    'pedido acima do teto' => [50, 15],
    'pedido menor' => [3, 3],
]);

test('sem autor nem assunto devolve um erro e não consulta nada', function (array $arguments) {
    Http::fake();

    expect(findBooks($arguments))->toBe(['error' => 'Informe um autor ou um assunto.']);
    Http::assertNothingSent();
})->with([
    'vazio' => [[]],
    'autor de tipo errado' => [['author' => 123]],
    'texto em branco' => [['query' => '   ']],
]);

test('falha do Open Library devolve unavailable e nenhum livro, sem exceção', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response('', 500)]);

    expect(findBooks(['author' => 'Itamar Vieira Junior']))->toBe(['total' => 0, 'books' => [], 'unavailable' => true]);
});

test('queda de conexão com o Open Library devolve unavailable e nenhum livro, sem exceção', function () {
    Http::fake(fn () => throw new ConnectionException('tempo esgotado'));

    expect(findBooks(['query' => 'romance']))->toBe(['total' => 0, 'books' => [], 'unavailable' => true]);
});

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

/** @param list<string> $publishers */
function publishedWork(string $title, array $publishers, int $index, string $author = 'Autora Fictícia'): array
{
    return [
        'title' => $title,
        'author_name' => [$author],
        'isbn' => [brazilianIsbn($index)],
        'number_of_pages_median' => 200,
        'first_publish_year' => 2001,
        'publisher' => $publishers,
    ];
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

test('sem autor, assunto nem editora devolve um erro e não consulta nada', function (array $arguments) {
    Http::fake();

    expect(findBooks($arguments))->toBe(['error' => 'Informe um autor, um assunto ou uma editora.']);
    Http::assertNothingSent();
})->with([
    'vazio' => [[]],
    'autor de tipo errado' => [['author' => 123]],
    'texto em branco' => [['query' => '   ']],
]);

test('editora que não é texto é recusada sem consultar nada, para não largar o filtro', function (mixed $publisher) {
    Http::fake();

    expect(findBooks(['author' => 'Fiódor Dostoiévski', 'publisher' => $publisher]))
        ->toBe(['error' => 'A editora precisa ser um texto, por exemplo "Editora 34".']);
    Http::assertNothingSent();
})->with([
    'número' => [34],
    'lista' => [['Editora 34']],
]);

test('editora vai para o Open Library, e só entram livros dela, com o nome da editora', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response(['docs' => [
        publishedWork('Crime e castigo', ['Editora 34', 'Companhia das Letras'], 1),
        publishedWork('Outro livro', ['Penguin-Companhia'], 2),
    ]])]);

    $result = findBooks(['publisher' => 'Editora 34']);

    expect(titlesFound($result))->toBe(['Crime e castigo'])
        ->and($result['total'])->toBe(1)
        ->and($result['books'][0])->toMatchArray(['title' => 'Crime e castigo', 'publisher' => 'Editora 34']);
    Http::assertSent(fn (Request $request) => $request['publisher'] === 'Editora 34' && $request['language'] === 'por');
});

test('o nome da editora casa sem diferença de caixa, acento ou pontuação', function (string $typed) {
    Http::fake(['openlibrary.org/search.json*' => Http::response(['docs' => [
        publishedWork('Livro único', ['Ação Editora (Brasil).'], 1),
    ]])]);

    expect(titlesFound(findBooks(['publisher' => $typed])))->toBe(['Livro único']);
})->with([
    'minúsculas sem acento' => ['acao editora'],
    'maiúsculas com acento' => ['AÇÃO EDITORA'],
    'com ponto final' => ['Ação Editora.'],
]);

test('sem livros da editora pedida, diz isso e não lista livros de outras editoras', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response(['docs' => [
        publishedWork('Outro livro', ['Penguin'], 1),
    ]])]);

    expect(findBooks(['publisher' => 'Editora Zebra']))->toBe([
        'total' => 0,
        'books' => [],
        'unavailable' => false,
        'say' => 'Não encontrei livros da editora Editora Zebra em edições em português do Brasil.',
    ]);
});

test('com editora, o aviso diz quantos livros há e que só edições brasileiras em português entram, sem garantir a lista toda', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response(['docs' => [
        publishedWork('Crime e castigo', ['Editora 34'], 1),
        publishedWork('Notas do subsolo', ['Editora 34'], 2),
    ]])]);

    $say = findBooks(['publisher' => 'Editora 34'])['say'];

    expect($say)->toBe('Encontrei 2 livro(s) da editora Editora 34 no Open Library. Só listo edições em português do Brasil, e a lista pode estar incompleta.');
});

test('com editora e limite menor que o total, o aviso diz quantos foram mostrados', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response(['docs' => [
        publishedWork('Crime e castigo', ['Editora 34'], 1),
        publishedWork('Notas do subsolo', ['Editora 34'], 2),
        publishedWork('Os demônios', ['Editora 34'], 3),
    ]])]);

    $result = findBooks(['publisher' => 'Editora 34', 'limit' => 1]);

    expect($result['books'])->toHaveCount(1)
        ->and($result['say'])->toEndWith('Mostro os primeiros 1.');
});

test('uma busca sem editora que passa do limite avisa que a lista pode estar incompleta', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response(['docs' => portugueseWorkDocs(20)])]);

    expect(findBooks(['query' => 'romance', 'limit' => 3])['say'])
        ->toBe('Encontrei 20 livro(s) e mostro os primeiros 3; a lista pode estar incompleta.');
});

test('uma busca sem editora que cabe no limite não traz aviso', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response(['docs' => portugueseWorkDocs(3)])]);

    expect(findBooks(['query' => 'romance']))->not->toHaveKey('say');
});

test('quando a Open Library falha numa busca por editora, não diz que a editora não tem livros', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response('', 500)]);

    expect(findBooks(['publisher' => 'Editora 34'])['say'])
        ->toBe('Não consegui consultar a Open Library agora, então não sei se a editora Editora 34 tem esses livros.');
});

test('o livro de outra editora não entra quando a busca também tem autor', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response(['docs' => [
        publishedWork('Crime e castigo', ['Editora 34'], 1, 'Autor Fictício'),
        publishedWork('Crime e castigo (Penguin)', ['Penguin'], 2, 'Autor Fictício'),
    ]])]);

    expect(titlesFound(findBooks(['author' => 'Autor Fictício', 'publisher' => 'Editora 34'])))->toBe(['Crime e castigo']);
});

test('falha do Open Library devolve unavailable e nenhum livro, sem exceção', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response('', 500)]);

    expect(findBooks(['author' => 'Itamar Vieira Junior']))->toBe(['total' => 0, 'books' => [], 'unavailable' => true]);
});

test('queda de conexão com o Open Library devolve unavailable e nenhum livro, sem exceção', function () {
    Http::fake(fn () => throw new ConnectionException('tempo esgotado'));

    expect(findBooks(['query' => 'romance']))->toBe(['total' => 0, 'books' => [], 'unavailable' => true]);
});

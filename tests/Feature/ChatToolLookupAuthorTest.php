<?php

use App\Enums\ReadingStatus;
use App\Models\Author;
use App\Models\Book;
use App\Services\Ai\Chat\Tools\LookupAuthorTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function lookupAuthor(array $arguments): array
{
    return app(LookupAuthorTool::class)->run(new ToolArguments($arguments));
}

/** @return array<string, mixed> */
function authorRecord(string $name, int $workCount, string $topWork = 'Dom Casmurro'): array
{
    return [
        'key' => 'OL'.$workCount.'A',
        'name' => $name,
        'birth_date' => '21 June 1839',
        'death_date' => '29 September 1908',
        'top_work' => $topWork,
        'work_count' => $workCount,
    ];
}

function fakeAuthorSearch(array $records): void
{
    Http::fake(['openlibrary.org/search/authors.json*' => Http::response(['docs' => $records])]);
}

test('devolve os fatos do Open Library e o que o usuário tem do autor na biblioteca', function () {
    fakeAuthorSearch([authorRecord('Machado de Assis', 245)]);
    ratedBook('Dom Casmurro', 'Machado de Assis', 5);
    ratedBook('Memórias póstumas de Brás Cubas', 'Machado de Assis', 4);

    expect(lookupAuthor(['name' => 'Machado de Assis']))->toBe([
        'name' => 'Machado de Assis',
        'birth_year' => 1839,
        'death_year' => 1908,
        'top_work' => 'Dom Casmurro',
        'work_count' => 245,
        'in_library' => [
            'books' => 2,
            'read' => 2,
            'average_rating' => 4.5,
            'titles' => ['Dom Casmurro', 'Memórias póstumas de Brás Cubas'],
        ],
        'unavailable' => false,
        'note' => 'Use só estes dados.',
    ]);
});

test('um livro relido conta uma vez, com a nota e o status da leitura mais recente', function () {
    fakeAuthorSearch([authorRecord('Machado de Assis', 245)]);
    $book = Book::factory()->withAuthors(['Machado de Assis'])->create(['title' => 'Dom Casmurro']);
    $book->readings()->create(['status' => ReadingStatus::Read, 'rating' => 2]);
    $book->readings()->create(['status' => ReadingStatus::Read, 'rating' => 5]);

    expect(lookupAuthor(['name' => 'Machado de Assis'])['in_library'])->toBe([
        'books' => 1,
        'read' => 1,
        'average_rating' => 5.0,
        'titles' => ['Dom Casmurro'],
    ]);
});

test('autor que não está na biblioteca tem in_library nulo', function () {
    fakeAuthorSearch([authorRecord('Machado de Assis', 245)]);

    expect(lookupAuthor(['name' => 'Machado de Assis'])['in_library'])->toBeNull();
});

test('um homônimo de mesma força deixa os fatos vazios, sem chutar', function () {
    fakeAuthorSearch([authorRecord('Ana Silva', 12, 'Livro A'), authorRecord('Ana Silva', 10, 'Livro B')]);

    expect(lookupAuthor(['name' => 'Ana Silva']))
        ->toMatchArray([
            'birth_year' => null,
            'death_year' => null,
            'top_work' => null,
            'work_count' => null,
            'unavailable' => false,
            'say' => 'Não consegui identificar esse autor com certeza.',
            'note' => 'Não invente dados.',
        ]);
});

test('autor com chave guardada na biblioteca busca os fatos pela chave, sem pesquisar pelo nome', function () {
    Author::query()->create(['name' => 'Liev Tolstói', 'open_library_key' => 'OL26320A']);
    Http::fake([
        'openlibrary.org/authors/OL26320A.json' => Http::response(['birth_date' => '9 September 1828', 'death_date' => '20 November 1910']),
        'openlibrary.org/search.json*' => Http::response(['numFound' => 1234, 'docs' => [['title' => 'Guerra e Paz']]]),
    ]);

    expect(lookupAuthor(['name' => 'Tolstói']))
        ->toMatchArray([
            'birth_year' => 1828,
            'death_year' => 1910,
            'top_work' => 'Guerra e Paz',
            'work_count' => 1234,
            'unavailable' => false,
            'note' => 'Use só estes dados.',
        ]);
    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'search/authors.json'));
});

test('um nome com acento que não acha nada é procurado sem acento', function () {
    Http::fake(fn (Request $request) => Http::response([
        'docs' => $request['q'] === 'Tolstoi' ? [authorRecord('Tolstoi', 245, 'Guerra e Paz')] : [],
    ]));

    expect(lookupAuthor(['name' => 'Tolstói']))
        ->toMatchArray(['birth_year' => 1839, 'death_year' => 1908, 'top_work' => 'Guerra e Paz', 'work_count' => 245, 'note' => 'Use só estes dados.']);
});

test('um nome com acento ambíguo nos dois jeitos de escrever deixa os fatos vazios', function () {
    fakeAuthorSearch([authorRecord('Tolstoi', 12, 'Livro A'), authorRecord('Tolstoi', 10, 'Livro B')]);

    expect(lookupAuthor(['name' => 'Tolstói']))
        ->toMatchArray(['birth_year' => null, 'work_count' => null, 'say' => 'Não consegui identificar esse autor com certeza.', 'note' => 'Não invente dados.']);
});

test('fatos que o Open Library não traz ficam nulos', function () {
    $record = authorRecord('Machado de Assis', 245);
    unset($record['birth_date'], $record['top_work']);
    fakeAuthorSearch([$record]);

    expect(lookupAuthor(['name' => 'Machado de Assis']))
        ->toMatchArray(['birth_year' => null, 'top_work' => null, 'death_year' => 1908, 'work_count' => 245]);
});

test('Open Library fora do ar devolve unavailable, mas a contagem da biblioteca continua', function () {
    Http::fake(['openlibrary.org/search/authors.json*' => Http::response('', 500)]);
    ratedBook('Dom Casmurro', 'Machado de Assis', 5);

    expect(lookupAuthor(['name' => 'Machado de Assis']))->toMatchArray([
        'birth_year' => null,
        'work_count' => null,
        'in_library' => ['books' => 1, 'read' => 1, 'average_rating' => 5.0, 'titles' => ['Dom Casmurro']],
        'unavailable' => true,
        'say' => 'Não consegui consultar a Open Library agora.',
        'note' => 'Não invente dados.',
    ]);
});

test('a definição recusa título de livro no nome e manda quem escreveu um livro para as ferramentas de livros', function () {
    $definition = app(LookupAuthorTool::class)->definition();

    expect($definition->properties['name']['description'])->toBe('Nome de uma pessoa (autor). Nunca um título de livro.')
        ->and($definition->description)->toContain('search_library')
        ->and($definition->description)->toContain('find_books');
});

test('sem nome devolve um erro e não consulta nada', function () {
    Http::fake();

    expect(lookupAuthor(['name' => ['Machado']]))->toBe(['error' => 'Informe o nome do autor.']);
    Http::assertNothingSent();
});

test('o que o usuário tem do autor é achado pela grafia transliterada', function () {
    fakeAuthorSearch([]);
    ratedBook('Crime e castigo', 'Fiódor Dostoiévski', 5);

    expect(lookupAuthor(['name' => 'Dostoevsky'])['in_library'])
        ->toBe(['books' => 1, 'read' => 1, 'average_rating' => 5.0, 'titles' => ['Crime e castigo']]);
});

test('autor com nome parecido na biblioteca sugere os nomes em did_you_mean', function () {
    fakeAuthorSearch([]);
    ratedBook('Hora da estrela', 'Clarice Lispector', 4);

    expect(lookupAuthor(['name' => 'Lipsector']))
        ->toMatchArray([
            'in_library' => null,
            'did_you_mean' => ['Clarice Lispector'],
            'say' => 'Não consegui identificar esse autor com certeza. Nenhum autor da biblioteca corresponde a "Lipsector".',
            'note' => 'Não invente dados. Se houver nomes em did_you_mean, tente um deles; senão diga que não há esse autor na biblioteca.',
        ]);
});

test('autor sem nome parecido na biblioteca tem did_you_mean vazio e o say dos fatos', function () {
    fakeAuthorSearch([]);
    ratedBook('Hora da estrela', 'Clarice Lispector', 4);

    expect(lookupAuthor(['name' => 'Orwell']))
        ->toMatchArray([
            'in_library' => null,
            'did_you_mean' => [],
            'say' => 'Não consegui identificar esse autor com certeza.',
            'note' => 'Não invente dados.',
        ]);
});

test('autor da biblioteca não ganha did_you_mean', function () {
    fakeAuthorSearch([]);
    ratedBook('Hora da estrela', 'Clarice Lispector', 4);

    expect(lookupAuthor(['name' => 'Lispector']))->not->toHaveKey('did_you_mean');
});

test('um título de livro da biblioteca não é tratado como nome de autor', function () {
    Http::fake();
    ratedBook('Sapiens: Uma breve história da humanidade', 'Yuval Noah Harari', 4);

    expect(lookupAuthor(['name' => 'Sapiens']))->toBe([
        'error' => '"Sapiens" é o título de um livro da biblioteca, não um autor. Não responda ainda: chame search_library com title para ver o autor e só então responda.',
    ]);
    Http::assertNothingSent();
});

test('um nome de autor da biblioteca continua sendo consultado mesmo que apareça em um título', function () {
    fakeAuthorSearch([authorRecord('Orwell', 12, 'A revolução dos bichos')]);
    ratedBook('Orwell', 'George Orwell', 5);

    expect(lookupAuthor(['name' => 'Orwell']))->toHaveKey('work_count', 12);
});

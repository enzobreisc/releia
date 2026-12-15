<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Services\Ai\Chat\Recommend\SearchPlanner;
use App\Services\Ai\Chat\Tools\RecommendBooksTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function recRun(array $arguments = []): array
{
    return app(RecommendBooksTool::class)->run(new ToolArguments($arguments));
}

function recTitles(array $result): array
{
    return array_column($result['books'], 'title');
}

/** A valid ISBN-13 of a Brazilian edition, one per index. */
function recIsbn(int $index): string
{
    $base = sprintf('97885%07d', $index);
    $sum = 0;

    foreach (str_split($base) as $position => $digit) {
        $sum += (int) $digit * ($position % 2 === 0 ? 1 : 3);
    }

    return $base.((10 - $sum % 10) % 10);
}

/** @return array<string, mixed> */
function recDoc(string $title, string $author, int $index): array
{
    return [
        'title' => $title,
        'author_name' => [$author],
        'isbn' => [recIsbn($index)],
        'number_of_pages_median' => 200,
        'first_publish_year' => 2001,
    ];
}

/**
 * Serves the docs of each author search by author name, and of each genre search by its query.
 *
 * @param  array<string, list<array<string, mixed>>>  $docsByAuthor
 * @param  array<string, list<array<string, mixed>>>  $docsByGenre
 */
function fakeRecommendationSearch(array $docsByAuthor, array $docsByGenre = []): void
{
    Http::fake(function (Request $request) use ($docsByAuthor, $docsByGenre) {
        $docs = isset($request['author'])
            ? ($docsByAuthor[$request['author']] ?? [])
            : ($docsByGenre[$request['q'] ?? ''] ?? []);

        return Http::response(['docs' => $docs]);
    });
}

function recAbandoned(string $title, string $author, ?string $genre = 'Ficção'): void
{
    Book::factory()->withAuthors([$author])->create(['title' => $title, 'genre' => $genre])
        ->readings()->create(['status' => ReadingStatus::Abandoned]);
}

function recReadUnrated(string $title, string $author, ?string $genre = 'Ficção'): void
{
    Book::factory()->withAuthors([$author])->create(['title' => $title, 'genre' => $genre])
        ->readings()->create(['status' => ReadingStatus::Read]);
}

test('a reader with no finished books gets a say and no search is sent', function () {
    Http::fake();
    recAbandoned('Livro largado', 'Autora');

    expect(recRun())->toMatchArray([
        'books' => [],
        'total' => 0,
        'unavailable' => false,
        'say' => 'Ainda não há leituras terminadas para recomendar com base no seu gosto. Posso buscar por autor ou assunto.',
    ]);
    Http::assertNothingSent();
});

test('the definition takes only a limit and is named recommend_books', function () {
    $definition = app(RecommendBooksTool::class)->definition();

    expect($definition->name)->toBe('recommend_books')
        ->and(array_keys($definition->properties))->toBe(['limit']);
});

test('livros que o usuário já tem não são recomendados', function () {
    ratedBook('O Processo', 'Franz Kafka', 5, isbn: recIsbn(900));
    fakeRecommendationSearch(['Franz Kafka' => [recDoc('O Processo', 'Franz Kafka', 900), recDoc('O Castelo', 'Franz Kafka', 901)]]);

    expect(recTitles(recRun()))->toBe(['O Castelo']);
});

test('um autor muito bem avaliado vem antes de um autor só curtido e de um gênero sem autor conhecido', function () {
    ratedBook('Kafka lido', 'Franz Kafka', 5, 'Ficção');
    ratedBook('Kafka lido 2', 'Franz Kafka', 5, 'Ficção');
    ratedBook('Camus lido', 'Albert Camus', 3, 'Ficção');
    ratedBook('Camus lido 2', 'Albert Camus', 3, 'Ficção');
    fakeRecommendationSearch(
        ['Franz Kafka' => [recDoc('Livro de Kafka', 'Franz Kafka', 1)], 'Albert Camus' => [recDoc('Livro de Camus', 'Albert Camus', 2)]],
        ['Ficção' => [recDoc('Livro de gênero', 'Outra Pessoa', 3)]],
    );

    expect(recTitles(recRun()))->toBe(['Livro de Kafka', 'Livro de Camus', 'Livro de gênero']);
});

test('um autor que o usuário costuma abandonar sobe menos que um autor só curtido', function () {
    ratedBook('Lido com nota 4', 'Autor Abandonado', 4);
    recAbandoned('Largado 1', 'Autor Abandonado');
    recAbandoned('Largado 2', 'Autor Abandonado');
    recAbandoned('Largado 3', 'Autor Abandonado');
    ratedBook('Lido com nota 3', 'Autor Curtido', 3);
    fakeRecommendationSearch([
        'Autor Abandonado' => [recDoc('Livro do abandonado', 'Autor Abandonado', 1)],
        'Autor Curtido' => [recDoc('Livro do curtido', 'Autor Curtido', 2)],
    ]);

    expect(recTitles(recRun()))->toBe(['Livro do curtido', 'Livro do abandonado']);
});

test('um autor com média até 2 fica de fora, mesmo quando seus livros aparecem numa busca por gênero', function () {
    ratedBook('Ruim 1', 'Autor Fraco', 2, 'Ficção');
    ratedBook('Ruim 2', 'Autor Fraco', 2, 'Ficção');
    ratedBook('Bom', 'Franz Kafka', 5, 'Ficção');
    fakeRecommendationSearch(
        ['Franz Kafka' => []],
        ['Ficção' => [recDoc('Livro do autor fraco', 'Autor Fraco', 1), recDoc('Livro de outro autor', 'Outra Pessoa', 2)]],
    );

    expect(recTitles(recRun()))->toBe(['Livro de outro autor']);
});

test('no máximo três livros de um mesmo autor entram na lista', function () {
    ratedBook('Lido', 'Franz Kafka', 5);
    fakeRecommendationSearch(['Franz Kafka' => [
        recDoc('Kafka 1', 'Franz Kafka', 1),
        recDoc('Kafka 2', 'Franz Kafka', 2),
        recDoc('Kafka 3', 'Franz Kafka', 3),
        recDoc('Kafka 4', 'Franz Kafka', 4),
        recDoc('Kafka 5', 'Franz Kafka', 5),
    ]]);

    expect(recRun())->toMatchArray(['total' => 3])
        ->and(recTitles(recRun()))->toHaveCount(3);
});

test('limit pede quantos livros mostrar, e o total conta todos os recomendados', function () {
    ratedBook('Lido', 'Franz Kafka', 5);
    fakeRecommendationSearch(['Franz Kafka' => [
        recDoc('Kafka 1', 'Franz Kafka', 1),
        recDoc('Kafka 2', 'Franz Kafka', 2),
        recDoc('Kafka 3', 'Franz Kafka', 3),
    ]]);

    $result = recRun(['limit' => 2]);

    expect($result['books'])->toHaveCount(2)
        ->and($result['total'])->toBe(3);
});

test('o limite padrão é 5 e nunca passa de 8', function (?int $requested, int $expected) {
    foreach (['Franz Kafka', 'Albert Camus', 'Jean-Paul Sartre'] as $author) {
        ratedBook("Lido de {$author}", $author, 5);
    }
    fakeRecommendationSearch([
        'Franz Kafka' => array_map(fn (int $index) => recDoc("Kafka {$index}", 'Franz Kafka', $index), [1, 2, 3]),
        'Albert Camus' => array_map(fn (int $index) => recDoc("Camus {$index}", 'Albert Camus', $index), [4, 5, 6]),
        'Jean-Paul Sartre' => array_map(fn (int $index) => recDoc("Sartre {$index}", 'Jean-Paul Sartre', $index), [7, 8, 9]),
    ]);
    $arguments = $requested === null ? [] : ['limit' => $requested];

    expect(recRun($arguments)['books'])->toHaveCount($expected);
})->with([
    'padrão' => [null, 5],
    'pedido acima do teto' => [50, 8],
]);

test('as razões usam os números do gosto do usuário', function () {
    ratedBook('Um', 'Franz Kafka', 5);
    ratedBook('Dois', 'Franz Kafka', 4);
    recReadUnrated('Três', 'Albert Camus');
    fakeRecommendationSearch([
        'Franz Kafka' => [recDoc('Livro de Kafka', 'Franz Kafka', 1)],
        'Albert Camus' => [recDoc('Livro de Camus', 'Albert Camus', 2)],
    ]);

    $reasons = array_column(recRun()['books'], 'reason', 'title');

    expect($reasons['Livro de Kafka'])->toBe('Você leu 2 livros de Franz Kafka, com média 4,5.')
        ->and($reasons['Livro de Camus'])->toBe('Você leu 1 livro de Albert Camus.');
});

test('um gênero que o usuário lê muito aparece como razão, com a média dele', function () {
    ratedBook('Um', 'Franz Kafka', 5, 'Filosofia');
    ratedBook('Dois', 'Franz Kafka', 4, 'Filosofia');
    fakeRecommendationSearch(
        ['Franz Kafka' => []],
        ['Filosofia' => [recDoc('Livro de filosofia', 'Outra Pessoa', 1)]],
    );

    expect(recRun()['books'][0]['reason'])->toBe('Gênero que você lê muito: Filosofia (média 4,5).');
});

test('sem razão específica, a recomendação diz que é do mesmo autor de livros lidos', function () {
    ratedBook('Lido 1', 'Autora Média', 3);
    ratedBook('Lido 2', 'Autora Média', 2);
    ratedBook('Lido 3', 'Autora Média', 3, 'Romance');
    fakeRecommendationSearch(['Autora Média' => [recDoc('Livro da autora', 'Autora Média', 1)]]);

    expect(recRun()['books'][0]['reason'])->toBe('Do mesmo autor de livros que você leu.');
});

test('uma falha do Open Library devolve unavailable, nenhum livro e um aviso, sem exceção', function () {
    ratedBook('Lido', 'Franz Kafka', 5);
    Http::fake(['openlibrary.org/search.json*' => Http::response('', 500)]);

    expect(recRun())->toBe([
        'books' => [],
        'total' => 0,
        'unavailable' => true,
        'note' => 'Liste os livros na ordem recebida, cada um com sua razão. Não reordene nem invente razões.',
        'say' => 'Não consegui consultar a Open Library agora, então não tenho livros novos para recomendar.',
    ]);
});

test('a busca nunca passa do limite de buscas ao Open Library', function () {
    foreach (range(1, 6) as $index) {
        ratedBook("Lido {$index}", "Autor {$index}", 5);
    }
    fakeRecommendationSearch([]);

    recRun();

    expect(SearchPlanner::MAX_SEARCHES)->toBe(4);
    Http::assertSentCount(SearchPlanner::MAX_SEARCHES);
});

test('o mesmo histórico produz a mesma lista, na mesma ordem', function () {
    ratedBook('Lido 1', 'Franz Kafka', 5, 'Ficção');
    ratedBook('Lido 2', 'Albert Camus', 3, 'Ficção');
    fakeRecommendationSearch(
        ['Franz Kafka' => [recDoc('B livro', 'Franz Kafka', 1), recDoc('A livro', 'Franz Kafka', 2)], 'Albert Camus' => [recDoc('C livro', 'Albert Camus', 3)]],
        ['Ficção' => [recDoc('D livro', 'Outra Pessoa', 4)]],
    );

    expect(recRun())->toBe(recRun());
});

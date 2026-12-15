<?php

use App\Models\Book;
use App\Services\Ai\Chat\Tools\RelatedToTool;
use App\Services\Ai\Chat\Tools\ToolArguments;

function relatedToResult(array $arguments): array
{
    return app(RelatedToTool::class)->run(new ToolArguments($arguments));
}

/**
 * @param  list<string>  $authors
 */
function relatedToBook(string $title, array $authors = [], ?string $genre = null, ?string $publisher = null): Book
{
    return Book::factory()->withAuthors($authors)->create([
        'title' => $title,
        'genre' => $genre,
        'publisher' => $publisher,
        'pages' => null,
        'published_year' => null,
    ]);
}

function relatedToTitles(array $result): array
{
    return array_column($result['books'], 'title');
}

test('a book sharing an author ranks above one sharing a genre, which ranks above one sharing a publisher', function () {
    relatedToBook('Base', ['Autora A'], 'Romance', 'Editora X');
    relatedToBook('Só editora', ['Autor Z'], 'Outro', 'Editora X');
    relatedToBook('Só gênero', ['Autor Y'], 'Romance', 'Outra');
    relatedToBook('Só autora', ['Autora A'], 'Outro', 'Outra');

    $result = relatedToResult(['title' => 'Base']);

    expect(relatedToTitles($result))->toBe(['Só autora', 'Só gênero', 'Só editora'])
        ->and(array_column($result['books'], 'score'))->toBe([3, 2, 1]);
});

test('each related book lists every reason it matched and their total score', function () {
    relatedToBook('Base', ['Autora A'], 'Romance', 'Editora X');
    relatedToBook('Tudo igual', ['Autora A'], 'Romance', 'Editora X');
    relatedToBook('Autora e gênero', ['Autora A'], 'Romance', 'Outra');

    $result = relatedToResult(['title' => 'Base']);

    expect($result['base'])->toBe(['title' => 'Base', 'authors' => ['Autora A']])
        ->and($result['books'][0])->toMatchArray([
            'title' => 'Tudo igual',
            'reasons' => ['same_author', 'same_genre', 'same_publisher'],
            'score' => 6,
        ])
        ->and($result['books'][1])->toMatchArray([
            'title' => 'Autora e gênero',
            'reasons' => ['same_author', 'same_genre'],
            'score' => 5,
        ]);
});

test('the base book is never listed among the related books', function () {
    relatedToBook('Base', ['Autora A'], 'Romance', 'Editora X');
    relatedToBook('Vizinho', ['Autora A']);

    $result = relatedToResult(['title' => 'Base']);

    expect($result['total'])->toBe(1)
        ->and(relatedToTitles($result))->toBe(['Vizinho']);
});

test('genre and publisher match without accents or case', function () {
    relatedToBook('Base', ['Autora A'], 'Ficção', 'Editora Ática');
    relatedToBook('Achado', ['Autor B'], 'ficcao', 'EDITORA ATICA');

    expect(relatedToResult(['title' => 'Base'])['books'][0])
        ->toMatchArray(['title' => 'Achado', 'reasons' => ['same_genre', 'same_publisher'], 'score' => 3]);
});

test('the related books are capped and the model is told the list is incomplete', function () {
    relatedToBook('Base', ['Autora A']);
    foreach (range(1, 10) as $number) {
        relatedToBook('Livro '.str_pad((string) $number, 2, '0', STR_PAD_LEFT), ['Autora A']);
    }

    $result = relatedToResult(['title' => 'Base']);

    expect($result['total'])->toBe(10)
        ->and(relatedToTitles($result))->toHaveCount(8)
        ->and(relatedToTitles($result)[0])->toBe('Livro 01')
        ->and($result['note'])->toBe('A lista está incompleta; mencione que há mais.');
});

test('a list that fits inside the cap carries no incomplete note', function () {
    relatedToBook('Base', ['Autora A']);
    relatedToBook('Vizinho', ['Autora A']);

    expect(relatedToResult(['title' => 'Base']))->not->toHaveKey('note');
});

test('a book with nothing in common with the others says there are no similar books', function () {
    relatedToBook('Base', ['Autora A'], 'Romance', 'Editora X');
    relatedToBook('Distante', ['Autor B'], 'Tecnologia', 'Outra');

    expect(relatedToResult(['title' => 'Base']))
        ->toBe([
            'status' => 'ok',
            'base' => ['title' => 'Base', 'authors' => ['Autora A']],
            'books' => [],
            'total' => 0,
            'say' => 'Não há outros livros parecidos na biblioteca.',
        ]);
});

test('a title that is not in the library is reported as not found', function () {
    expect(relatedToResult(['title' => 'Inexistente']))
        ->toBe(['status' => 'not_found', 'say' => 'Não achei "Inexistente" na biblioteca.']);
});

test('a title shared by several books asks which one is meant', function () {
    relatedToBook('Mesmo título', ['Autora A']);
    relatedToBook('Mesmo título', ['Autor B']);

    expect(relatedToResult(['title' => 'Mesmo título']))
        ->toMatchArray([
            'status' => 'ambiguous',
            'matches' => ['Mesmo título', 'Mesmo título'],
            'say' => 'Há mais de um livro com esse nome: Mesmo título; Mesmo título. Qual deles?',
        ]);
});

test('a blank title asks which book to use as the base', function () {
    expect(relatedToResult(['title' => '  ']))
        ->toBe(['status' => 'invalid', 'say' => 'Diga qual livro você quer usar como base.']);
});

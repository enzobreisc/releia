<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Services\Ai\Chat\Tools\TasteProfileTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use Illuminate\Support\Carbon;

afterEach(fn () => Carbon::setTestNow());

/** @return array<string, mixed> */
function tasteResult(): array
{
    return (new TasteProfileTool)->run(new ToolArguments([]));
}

function tasteBook(string $title, string $author, ?string $genre = 'Romance', ?int $pages = 300): Book
{
    return Book::factory()->withAuthors([$author])->create(['title' => $title, 'genre' => $genre, 'pages' => $pages]);
}

function tasteRated(string $title, string $author, int $rating): void
{
    tasteBook($title, $author)->readings()->create(['status' => ReadingStatus::Read, 'rating' => $rating]);
}

test('an empty library says there are no finished readings and lists nothing', function () {
    Book::factory()->withAuthors(['Autora'])->create()->readings()->create(['status' => ReadingStatus::WantToRead]);

    expect(tasteResult())->toBe([
        'books_read' => 0,
        'say' => 'Ainda não há leituras terminadas para conhecer seu gosto.',
    ]);
});

test('the definition takes no parameters and is named taste_profile', function () {
    $definition = (new TasteProfileTool)->definition();

    expect($definition->name)->toBe('taste_profile')
        ->and($definition->properties)->toBe([]);
});

test('genres and authors are ranked by books read with their average rating', function () {
    tasteBook('Livro 1', 'Clarice Lispector')->readings()->create(['status' => ReadingStatus::Read, 'rating' => 5]);
    tasteBook('Livro 2', 'Clarice Lispector')->readings()->create(['status' => ReadingStatus::Read, 'rating' => 4]);
    tasteBook('Livro 3', 'Virginia Woolf')->readings()->create(['status' => ReadingStatus::Read, 'rating' => 2]);
    tasteBook('Livro 4', 'Machado de Assis', 'Ficção')->readings()->create(['status' => ReadingStatus::Read, 'rating' => 3]);

    $result = tasteResult();

    expect($result['books_read'])->toBe(4)
        ->and($result['top_genres'])->toBe([
            ['genre' => 'Romance', 'books_read' => 3, 'average_rating' => 3.7],
            ['genre' => 'Ficção', 'books_read' => 1, 'average_rating' => 3.0],
        ])
        ->and($result['top_authors'])->toBe([
            ['author' => 'Clarice Lispector', 'books_read' => 2, 'average_rating' => 4.5],
            ['author' => 'Machado de Assis', 'books_read' => 1, 'average_rating' => 3.0],
            ['author' => 'Virginia Woolf', 'books_read' => 1, 'average_rating' => 2.0],
        ]);
});

test('a genre or author without any rating has a null average rating', function () {
    tasteBook('Sem nota', 'Autor Sem Nota', 'Mistério')->readings()->create(['status' => ReadingStatus::Read]);

    expect(tasteResult()['top_genres'])->toBe([
        ['genre' => 'Mistério', 'books_read' => 1, 'average_rating' => null],
    ])->and(tasteResult()['high_rated_authors'])->toBe([]);
});

test('books without a genre are left out of the genre ranking', function () {
    tasteBook('Sem gênero', 'Autora', null)->readings()->create(['status' => ReadingStatus::Read, 'rating' => 5]);
    tasteBook('Gênero vazio', 'Autora', '   ')->readings()->create(['status' => ReadingStatus::Read, 'rating' => 5]);

    expect(tasteResult()['top_genres'])->toBe([]);
});

test('an author is high rated from an average of 4.0 and not from 3.9', function () {
    foreach (range(1, 9) as $number) {
        tasteRated("Quase {$number}", 'Autor Quase', 4);
    }
    tasteRated('Quase 10', 'Autor Quase', 3);
    foreach (range(1, 4) as $number) {
        tasteRated("Sempre {$number}", 'Autora Sempre', 4);
    }

    expect(tasteResult()['high_rated_authors'])->toBe([
        ['author' => 'Autora Sempre', 'average_rating' => 4.0, 'books_read' => 4],
    ]);
});

test('high rated authors are ordered by average rating and then by books read', function () {
    tasteRated('Alta 1', 'Autora Alta', 5);
    tasteRated('Alta 2', 'Autora Alta', 5);
    tasteRated('Média', 'Autor Media', 4);
    tasteRated('Maior', 'Autora Maior', 4);
    tasteRated('Maior 2', 'Autora Maior', 4);

    expect(array_column(tasteResult()['high_rated_authors'], 'author'))->toBe([
        'Autora Alta',
        'Autora Maior',
        'Autor Media',
    ]);
});

test('abandoned authors and genres list the top three by count', function () {
    tasteBook('Lido', 'Eva', 'Poesia')->readings()->create(['status' => ReadingStatus::Read, 'rating' => 4]);
    tasteBook('Um', 'Ana', 'Terror')->readings()->create(['status' => ReadingStatus::Abandoned]);
    tasteBook('Dois', 'Ana', 'Suspense')->readings()->create(['status' => ReadingStatus::Abandoned]);
    tasteBook('Três', 'Bruno', 'Terror')->readings()->create(['status' => ReadingStatus::Abandoned]);
    tasteBook('Quatro', 'Bruno', 'Suspense')->readings()->create(['status' => ReadingStatus::Abandoned]);
    tasteBook('Cinco', 'Carla', 'Terror')->readings()->create(['status' => ReadingStatus::Abandoned]);
    tasteBook('Seis', 'Diego', 'Drama')->readings()->create(['status' => ReadingStatus::Abandoned]);
    tasteBook('Sete', 'Carla', 'Comédia')->readings()->create(['status' => ReadingStatus::Abandoned]);

    expect(tasteResult()['abandoned'])->toBe([
        'authors' => [
            ['author' => 'Ana', 'count' => 2],
            ['author' => 'Bruno', 'count' => 2],
            ['author' => 'Carla', 'count' => 2],
        ],
        'genres' => [
            ['genre' => 'Terror', 'count' => 3],
            ['genre' => 'Suspense', 'count' => 2],
            ['genre' => 'Comédia', 'count' => 1],
        ],
    ]);
});

test('abandoned books do not count as finished books', function () {
    tasteBook('Abandonado', 'Ana', 'Terror')->readings()->create(['status' => ReadingStatus::Abandoned, 'rating' => 1]);

    expect(tasteResult())->toMatchArray(['books_read' => 0, 'say' => 'Ainda não há leituras terminadas para conhecer seu gosto.']);
});

test('top lists are capped at five authors and five genres', function () {
    foreach (['Ana', 'Bia', 'Caio', 'Dora', 'Eva', 'Fábio'] as $index => $author) {
        tasteBook("Livro {$index}", $author, "Gênero {$index}")->readings()->create(['status' => ReadingStatus::Read, 'rating' => 3]);
    }

    $result = tasteResult();

    expect($result['top_authors'])->toHaveCount(5)
        ->and($result['top_genres'])->toHaveCount(5);
});

test('the pace counts the last twelve months and averages whole days to finish', function () {
    Carbon::setTestNow('2026-12-15 10:00:00');

    tasteBook('Recente', 'Autora')->readings()->create([
        'status' => ReadingStatus::Read, 'started_at' => '2026-05-01', 'finished_at' => '2026-06-01',
    ]);
    tasteBook('Antigo', 'Autora')->readings()->create([
        'status' => ReadingStatus::Read, 'started_at' => '2025-12-01', 'finished_at' => '2025-12-14',
    ]);
    tasteBook('Sem início', 'Autora')->readings()->create([
        'status' => ReadingStatus::Read, 'finished_at' => '2026-02-10',
    ]);
    tasteBook('Terminou antes', 'Autora')->readings()->create([
        'status' => ReadingStatus::Read, 'started_at' => '2026-03-10', 'finished_at' => '2026-03-05',
    ]);

    expect(tasteResult()['pace'])->toBe([
        'finished_last_12_months' => 3,
        'average_days_to_finish' => 15,
    ]);
});

test('the pace has no average days when no finished book has a start date', function () {
    tasteBook('Sem datas', 'Autora')->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2026-02-10']);

    expect(tasteResult()['pace']['average_days_to_finish'])->toBeNull();
});

test('the average pages use finished books with a known page count', function () {
    tasteBook('Cem', 'Autora', 'Romance', 100)->readings()->create(['status' => ReadingStatus::Read]);
    tasteBook('Duzentos', 'Autora', 'Romance', 200)->readings()->create(['status' => ReadingStatus::Read]);
    tasteBook('Sem páginas', 'Autora', 'Romance', null)->readings()->create(['status' => ReadingStatus::Read]);
    tasteBook('Abandonado', 'Autora', 'Romance', 999)->readings()->create(['status' => ReadingStatus::Abandoned]);

    expect(tasteResult()['average_pages'])->toBe(150);
});

test('a re-read counts once, by its current reading', function () {
    $reread = tasteBook('Releitura', 'Autora Releitura');
    $reread->readings()->create(['status' => ReadingStatus::Read, 'rating' => 1]);
    $reread->readings()->create(['status' => ReadingStatus::Read, 'rating' => 5]);

    $abandonedReread = tasteBook('Abandonada depois', 'Autor Abandonado');
    $abandonedReread->readings()->create(['status' => ReadingStatus::Read, 'rating' => 4]);
    $abandonedReread->readings()->create(['status' => ReadingStatus::Abandoned]);

    $result = tasteResult();

    expect($result['books_read'])->toBe(1)
        ->and($result['top_authors'])->toBe([
            ['author' => 'Autora Releitura', 'books_read' => 1, 'average_rating' => 5.0],
        ])
        ->and($result['abandoned']['authors'])->toBe([
            ['author' => 'Autor Abandonado', 'count' => 1],
        ]);
});

test('the result stays small for a rich library', function () {
    $authors = ['Clarice Lispector', 'Machado de Assis', 'Émile Zola', 'João Guimarães Rosa', 'Virginia Woolf', 'Graciliano Ramos', 'José Saramago', 'Érico Veríssimo'];
    $genres = ['Ficção científica', 'Romance histórico', 'Clássicos brasileiros', 'Poesia', 'Não ficção', 'Biografia'];

    foreach (range(0, 39) as $index) {
        $book = tasteBook("Livro número {$index}", $authors[$index % count($authors)], $genres[$index % count($genres)]);
        $book->readings()->create([
            'status' => $index % 3 === 0 ? ReadingStatus::Abandoned : ReadingStatus::Read,
            'rating' => $index % 3 === 0 ? null : $index % 5 + 1,
            'started_at' => '2026-01-01',
            'finished_at' => '2026-02-01',
        ]);
    }

    expect(strlen(json_encode(tasteResult(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)))->toBeLessThan(3000);
});

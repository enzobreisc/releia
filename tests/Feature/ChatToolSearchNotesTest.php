<?php

use App\Enums\NoteKind;
use App\Models\Book;
use App\Models\Note;
use App\Services\Ai\Chat\Tools\SearchNotesTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use Illuminate\Support\Carbon;

function notesResult(array $arguments = []): array
{
    return (new SearchNotesTool)->run(new ToolArguments($arguments));
}

function noteFor(Book $book, string $body, NoteKind $kind = NoteKind::Excerpt, ?int $page = null): Note
{
    return Note::factory()->create(['book_id' => $book->id, 'body_md' => $body, 'kind' => $kind, 'page' => $page]);
}

function bookTitled(string $title): Book
{
    return Book::factory()->withAuthors(['Autor de anotações'])->create(['title' => $title]);
}

test('notes match their text without accents or case', function () {
    $book = bookTitled('Ensaios');
    noteFor($book, 'A ação do tempo muda tudo');
    noteFor($book, 'Outra frase sem relação');

    $result = notesResult(['query' => 'ACAO do tempo']);

    expect($result['total'])->toBe(1)
        ->and($result['notes'][0]['text'])->toBe('A ação do tempo muda tudo');
});

test('notes of a book match by part of its title', function () {
    noteFor(bookTitled('Memórias do cárcere'), 'Trecho de memória');
    noteFor(bookTitled('Ensaios sobre a lentidão'), 'Outro trecho');

    expect(notesResult(['book' => 'memorias'])['notes'])->toHaveCount(1)
        ->and(notesResult(['book' => 'memorias'])['notes'][0]['book'])->toBe('Memórias do cárcere');
});

test('a query naming a library book returns that book\'s notes when no note text matches', function () {
    noteFor(bookTitled('Flores para Algernon'), 'Uma passagem qualquer');
    noteFor(bookTitled('Outro livro'), 'Nota de outro livro');

    $result = notesResult(['query' => 'Flores para Algernon']);

    expect($result['total'])->toBe(1)
        ->and($result['notes'][0])->toMatchArray(['book' => 'Flores para Algernon', 'text' => 'Uma passagem qualquer']);
});

test('the book fallback still applies the kind and tag filters', function () {
    $book = bookTitled('Flores para Algernon');
    noteFor($book, 'Uma citação #ciencia', NoteKind::Quote);
    noteFor($book, 'Uma reflexão #ciencia', NoteKind::Reflection);
    noteFor($book, 'Outra reflexão #arte', NoteKind::Reflection);

    $result = notesResult(['query' => 'Flores para Algernon', 'kind' => 'reflection', 'tag' => 'ciencia']);

    expect(array_column($result['notes'], 'text'))->toBe(['Uma reflexão #ciencia']);
});

test('a query that matches note text wins over a book with the same words in its title', function () {
    noteFor(bookTitled('Tempo'), 'Uma nota sobre o tempo');
    noteFor(bookTitled('Ensaios'), 'Outra nota sem relação');

    expect(array_column(notesResult(['query' => 'tempo'])['notes'], 'text'))->toBe(['Uma nota sobre o tempo']);
});

test('a query naming a book is not used as a book fallback when a book was given', function () {
    noteFor(bookTitled('Flores para Algernon'), 'Uma passagem qualquer');

    expect(notesResult(['query' => 'Flores para Algernon', 'book' => 'Dom Casmurro']))->toBe(['total' => 0, 'notes' => []]);
});

test('notes match a tag with or without its hash and in any case', function () {
    $book = bookTitled('Filosofia');
    noteFor($book, 'Pensar sobre a morte #Filosofia');
    noteFor($book, 'Uma receita de bolo #culinaria');

    expect(notesResult(['tag' => '#filosofia'])['total'])->toBe(1)
        ->and(notesResult(['tag' => 'filosofia'])['notes'][0]['tags'])->toBe(['filosofia']);
});

test('notes filter by kind', function () {
    $book = bookTitled('Tipos');
    noteFor($book, 'Uma citação', NoteKind::Quote);
    noteFor($book, 'Uma reflexão', NoteKind::Reflection);

    expect(array_column(notesResult(['kind' => 'quote'])['notes'], 'text'))->toBe(['Uma citação']);
});

test('the newest notes come first', function () {
    $book = bookTitled('Ordem');
    Note::factory()->create(['book_id' => $book->id, 'body_md' => 'Antiga', 'created_at' => Carbon::parse('2024-01-01')]);
    Note::factory()->create(['book_id' => $book->id, 'body_md' => 'Recente', 'created_at' => Carbon::parse('2025-01-01')]);

    expect(array_column(notesResult()['notes'], 'text'))->toBe(['Recente', 'Antiga']);
});

test('a long note text is cut to 280 characters with an ellipsis', function () {
    noteFor(bookTitled('Longo'), str_repeat('a', 300), NoteKind::Reflection, 42);

    $note = notesResult()['notes'][0];

    expect($note['text'])->toBe(str_repeat('a', 280).'…')
        ->and($note)->toMatchArray(['book' => 'Longo', 'page' => 42, 'kind' => 'reflection']);
});

test('a short note text is returned whole', function () {
    noteFor(bookTitled('Curto'), 'Frase curta');

    expect(notesResult()['notes'][0]['text'])->toBe('Frase curta');
});

test('a search with no matching notes returns an empty result', function () {
    noteFor(bookTitled('Vazio'), 'Algo qualquer');

    expect(notesResult(['query' => 'inexistente']))->toBe(['total' => 0, 'notes' => []]);
});

test('the definition keeps a book title out of the query and names the book parameter', function () {
    $properties = (new SearchNotesTool)->definition()->properties;

    expect($properties['book']['description'])->toContain('Título do livro')
        ->and($properties['query']['description'])->toContain('nunca o título de um livro');
});

test('the limit is capped at twenty while the total counts every match', function () {
    $book = bookTitled('Muitas');
    foreach (range(1, 25) as $index) {
        noteFor($book, "Nota número {$index}");
    }

    $result = notesResult(['limit' => 50]);

    expect($result['total'])->toBe(25)
        ->and($result['notes'])->toHaveCount(20);
});

<?php

use App\Enums\ReadingStatus;
use App\Http\Presenters\ChatPresenter;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Services\Ai\Chat\ChatRole;

function bookReference(Book $book): array
{
    return ['id' => $book->id, 'title' => $book->title];
}

function bookToolResult(ChatConversation $conversation, string $toolName, array $books): void
{
    $conversation->entries()->create([
        'role' => ChatRole::Tool,
        'content' => json_encode(['total' => count($books), 'books' => $books], JSON_THROW_ON_ERROR),
        'tool_name' => $toolName,
    ]);
}

/**
 * @param  list<array{0: string, 1: list<array<string, mixed>>}>  $toolResults  tool name and books returned by each call
 */
function assistantTurn(string $answer, array $toolResults = [], string $question = 'Pergunta'): ChatConversation
{
    $conversation = ChatConversation::create(['title' => 'Conversa']);
    $conversation->entries()->create(['role' => ChatRole::User, 'content' => $question]);

    foreach ($toolResults as [$toolName, $books]) {
        bookToolResult($conversation, $toolName, $books);
    }

    $conversation->entries()->create(['role' => ChatRole::Assistant, 'content' => $answer]);

    return $conversation;
}

function presentedAnswers(ChatConversation $conversation): array
{
    return ChatPresenter::messages($conversation->entries()->orderBy('id')->get(), collect());
}

function cardsOf(ChatConversation $conversation): array
{
    return array_map(fn (array $message): array => $message['books'] ?? [], presentedAnswers($conversation));
}

test('a book named in the answer gets a card with the presenter fields', function () {
    $book = ratedBook('Dom Casmurro', 'Machado de Assis', 5);

    $messages = presentedAnswers(assistantTurn('Dom Casmurro é um clássico.', [['search_library', [bookReference($book)]]]));

    expect($messages[1]['books'])->toHaveCount(1)
        ->and(array_keys($messages[1]['books'][0]))->toBe(['id', 'title', 'authors', 'cover_url', 'status', 'status_label'])
        ->and($messages[1]['books'][0])->toMatchArray([
            'id' => $book->id,
            'title' => 'Dom Casmurro',
            'authors' => 'Machado de Assis',
            'cover_url' => null,
            'status' => ReadingStatus::Read->value,
            'status_label' => ReadingStatus::Read->label(),
        ]);
});

test('a book found by a tool but not named in the answer gets no card', function () {
    $named = ratedBook('Dom Casmurro', 'Machado de Assis', 5);
    $unnamed = ratedBook('Memórias póstumas', 'Machado de Assis', 4);

    $cards = cardsOf(assistantTurn(
        'Dom Casmurro é um clássico.',
        [['search_library', [bookReference($named), bookReference($unnamed)]]],
    ));

    expect(array_column($cards[1], 'id'))->toBe([$named->id]);
});

test('a title is matched in the answer without accents or case', function () {
    $book = ratedBook('Ação e reflexão', 'Autora Teste', 3);

    $cards = cardsOf(assistantTurn('vale ler acao e REFLEXAO.', [['search_library', [bookReference($book)]]]));

    expect(array_column($cards[1], 'id'))->toBe([$book->id]);
});

test('books returned by compare_books and related_to get cards', function () {
    $compared = ratedBook('Capitães da areia', 'Jorge Amado', 4);
    $related = ratedBook('Gabriela, cravo e canela', 'Jorge Amado', 4);

    $cards = cardsOf(assistantTurn(
        'Capitães da areia e Gabriela, cravo e canela são parecidos.',
        [
            ['compare_books', [bookReference($compared)]],
            ['related_to', [bookReference($related)]],
        ],
    ));

    expect(array_column($cards[1], 'id'))->toBe([$compared->id, $related->id]);
});

test('books returned by find_books get no cards', function () {
    $book = ratedBook('Livro novo', 'Autor Novo', 4);

    $cards = cardsOf(assistantTurn('Livro novo é uma boa opção.', [['find_books', [bookReference($book)]]]));

    expect($cards[1])->toBe([]);
});

test('at most eight cards are shown, in the order the tools returned them', function () {
    $books = [];

    foreach (range(1, 10) as $number) {
        $books[] = ratedBook("Livro número {$number}", 'Autor Ordem', 3);
    }

    $answer = implode('. ', array_map(fn (Book $book): string => $book->title, $books));
    $cards = cardsOf(assistantTurn($answer, [['search_library', array_map(bookReference(...), $books)]]));

    expect(array_column($cards[1], 'id'))->toBe(array_map(fn (Book $book): int => $book->id, array_slice($books, 0, 8)));
});

test('a book returned by several tools gets a single card', function () {
    $book = ratedBook('Dom Casmurro', 'Machado de Assis', 5);

    $cards = cardsOf(assistantTurn('Dom Casmurro.', [
        ['search_library', [bookReference($book)]],
        ['related_to', [bookReference($book)]],
    ]));

    expect(array_column($cards[1], 'id'))->toBe([$book->id]);
});

test('a book deleted after the tool ran gets no card', function () {
    $book = ratedBook('Dom Casmurro', 'Machado de Assis', 5);
    $conversation = assistantTurn('Dom Casmurro.', [['search_library', [bookReference($book)]]]);
    $book->delete();

    expect(cardsOf($conversation)[1])->toBe([]);
});

test('malformed tool results and results without book ids give no cards', function (string $content) {
    $conversation = ChatConversation::create(['title' => 'Conversa']);
    $conversation->entries()->create(['role' => ChatRole::User, 'content' => 'Pergunta']);
    $conversation->entries()->create(['role' => ChatRole::Tool, 'content' => $content, 'tool_name' => 'search_library']);
    $conversation->entries()->create(['role' => ChatRole::Assistant, 'content' => 'Dom Casmurro e Outro livro.']);

    expect(cardsOf($conversation)[1])->toBe([]);
})->with([
    'invalid json' => ['{"books":['],
    'no books key' => ['{"total":0}'],
    'books is not a list' => ['{"books":"Dom Casmurro"}'],
    'old content without ids' => ['{"books":[{"title":"Dom Casmurro","authors":["Machado de Assis"]}]}'],
    'empty title' => ['{"books":[{"id":1,"title":"   "}]}'],
]);

test('a user message starts a new turn so books of the previous turn get no cards', function () {
    $book = ratedBook('Dom Casmurro', 'Machado de Assis', 5);
    $conversation = assistantTurn('Dom Casmurro é ótimo.', [['search_library', [bookReference($book)]]]);
    $conversation->entries()->create(['role' => ChatRole::User, 'content' => 'E o que mais?']);
    $conversation->entries()->create(['role' => ChatRole::Assistant, 'content' => 'Dom Casmurro de novo.']);

    $messages = presentedAnswers($conversation);

    expect($messages[1]['books'])->toHaveCount(1)
        ->and($messages[3]['books'])->toBe([]);
});

test('every library book named in the answer gets a card carrying the id its link opens', function () {
    $first = ratedBook('Dom Casmurro', 'Machado de Assis', 5);
    $second = ratedBook('Memórias Póstumas', 'Machado de Assis', 4);
    $unnamed = ratedBook('Quincas Borba', 'Machado de Assis', 3);

    $cards = cardsOf(assistantTurn('Dom Casmurro e Memórias Póstumas.', [
        ['search_library', array_map(bookReference(...), [$first, $second, $unnamed])],
    ]));

    expect(array_column($cards[1], 'id'))->toBe([$first->id, $second->id]);
});

test('books of the queue named in the answer get cards', function () {
    $book = ratedBook('Dom Casmurro', 'Machado de Assis', 5);
    $conversation = ChatConversation::create(['title' => 'Fila']);
    $conversation->entries()->create(['role' => ChatRole::User, 'content' => 'O que tem na fila?']);
    $conversation->entries()->create([
        'role' => ChatRole::Tool,
        'content' => json_encode(['count' => 1, 'items' => [['position' => 1, ...bookReference($book)]]], JSON_THROW_ON_ERROR),
        'tool_name' => 'get_queue',
    ]);
    $conversation->entries()->create(['role' => ChatRole::Assistant, 'content' => 'Na fila você tem Dom Casmurro.']);

    expect(array_column(cardsOf($conversation)[1], 'id'))->toBe([$book->id]);
});

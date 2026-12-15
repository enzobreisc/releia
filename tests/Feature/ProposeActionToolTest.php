<?php

use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Enums\ReadingStatus;
use App\Enums\StoreType;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatProposal;
use App\Models\QueueItem;
use App\Models\ShoppingItem;
use App\Services\Ai\Chat\ChatRole;
use App\Services\Ai\Chat\ChatTurnContext;
use App\Services\Ai\Chat\Tools\ProposeActionTool;
use App\Services\Ai\Chat\Tools\ToolArguments;

function proposalConversation(): ChatConversation
{
    $conversation = ChatConversation::create(['title' => 'Fila']);
    app(ChatTurnContext::class)->start($conversation, ChatProposal::latestId());

    return $conversation;
}

/** @param array<string, mixed> $arguments */
function runProposeAction(array $arguments): array
{
    return app(ProposeActionTool::class)->run(new ToolArguments($arguments));
}

test('the turn context is shared within the app, so the tool finds the running conversation', function () {
    expect(app(ChatTurnContext::class))->toBe(app(ChatTurnContext::class));
});

test('proposing a book for the queue records a pending proposal and says nothing was saved', function () {
    $conversation = proposalConversation();
    $book = Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Noites Brancas']);

    $result = runProposeAction(['kind' => 'add_to_queue', 'title' => 'Noites Brancas']);

    expect($result)->toBe([
        'status' => 'proposed',
        'say' => 'Posso fazer isso. A proposta está logo abaixo, é só confirmar.',
        'note' => 'Não afirme que algo foi gravado.',
    ])->and(QueueItem::count())->toBe(0);

    $proposal = ChatProposal::sole();
    expect($proposal)->toMatchArray([
        'chat_conversation_id' => $conversation->id,
        'book_id' => $book->id,
        'title' => 'Noites Brancas',
        'author' => 'Ana Souza',
    ])->and($proposal->kind)->toBe(ProposalKind::AddToQueue)
        ->and($proposal->status)->toBe(ProposalStatus::Pending);
});

test('proposing a book already in the queue is reported as already there', function () {
    proposalConversation();
    $book = Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Noites Brancas']);
    QueueItem::create(['book_id' => $book->id, 'position' => 1, 'added_at' => now()]);

    expect(runProposeAction(['kind' => 'add_to_queue', 'title' => 'Noites Brancas']))->toBe([
        'status' => 'already_exists',
        'say' => '"Noites Brancas" já está na fila. Nada a propor.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('proposing a book already marked as want to read is reported as already there', function () {
    proposalConversation();
    $book = Book::factory()->create(['title' => 'Categorias']);
    $book->readings()->create(['status' => ReadingStatus::WantToRead]);

    expect(runProposeAction(['kind' => 'mark_want_to_read', 'title' => 'Categorias']))->toBe([
        'status' => 'already_exists',
        'say' => '"Categorias" já está como quero ler. Nada a propor.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('marking a book being read as want to read is refused, since it would pause the reading', function () {
    proposalConversation();
    $book = Book::factory()->create(['title' => 'Categorias']);
    $book->readings()->create(['status' => ReadingStatus::Reading]);

    expect(runProposeAction(['kind' => 'mark_want_to_read', 'title' => 'Categorias']))->toBe([
        'status' => 'not_applicable',
        'say' => 'Você já está lendo "Categorias". Não há o que propor.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('marking a book already read as want to read is refused, since it would start a reread', function () {
    proposalConversation();
    $book = Book::factory()->create(['title' => 'Categorias']);
    $book->readings()->create(['status' => ReadingStatus::Read]);

    expect(runProposeAction(['kind' => 'mark_want_to_read', 'title' => 'Categorias']))->toBe([
        'status' => 'not_applicable',
        'say' => 'Você já leu "Categorias". Não proponho marcar como quero ler.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('marking a book with no reading as want to read is proposed', function () {
    proposalConversation();
    Book::factory()->create(['title' => 'Categorias']);

    expect(runProposeAction(['kind' => 'mark_want_to_read', 'title' => 'Categorias']))
        ->toMatchArray(['status' => 'proposed'])
        ->and(ChatProposal::sole()->kind)->toBe(ProposalKind::MarkWantToRead);
});

test('marking an abandoned book as want to read is proposed', function () {
    proposalConversation();
    $book = Book::factory()->create(['title' => 'Categorias']);
    $book->readings()->create(['status' => ReadingStatus::Abandoned]);

    expect(runProposeAction(['kind' => 'mark_want_to_read', 'title' => 'Categorias']))
        ->toMatchArray(['status' => 'proposed'])
        ->and(ChatProposal::sole()->book_id)->toBe($book->id);
});

test('proposing a shopping item already on the unbought list is reported as already there', function () {
    proposalConversation();
    ShoppingItem::create(['title' => 'Os Demônios', 'author' => '', 'store_type' => StoreType::Online]);

    expect(runProposeAction(['kind' => 'add_to_shopping', 'title' => 'os demonios']))->toBe([
        'status' => 'already_exists',
        'say' => '"os demonios" já está na lista de compras. Nada a propor.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('a shopping item already bought does not block a new shopping proposal', function () {
    proposalConversation();
    ShoppingItem::create(['title' => 'Os Demônios', 'author' => '', 'store_type' => StoreType::Online, 'bought_at' => now()]);

    expect(runProposeAction(['kind' => 'add_to_shopping', 'title' => 'Os Demônios', 'author' => 'Dostoiévski']))
        ->toMatchArray(['status' => 'proposed']);

    expect(ChatProposal::sole())->toMatchArray([
        'book_id' => null,
        'title' => 'Os Demônios',
        'author' => 'Dostoiévski',
    ]);
});

test('proposing the same action twice in a conversation waits for the first one', function () {
    proposalConversation();
    Book::factory()->create(['title' => 'Noites Brancas']);

    runProposeAction(['kind' => 'add_to_queue', 'title' => 'Noites Brancas']);

    expect(runProposeAction(['kind' => 'add_to_queue', 'title' => 'Noites Brancas']))->toBe([
        'status' => 'already_exists',
        'say' => 'Já propus isso. Aguardando a confirmação.',
    ])->and(ChatProposal::count())->toBe(1);
});

test('a book that is not in the library is reported as not found', function () {
    proposalConversation();

    expect(runProposeAction(['kind' => 'add_to_queue', 'title' => 'Sapiens']))->toBe([
        'status' => 'not_found',
        'say' => 'Não achei "Sapiens" na biblioteca.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('books sharing a title are ambiguous and list their titles', function () {
    proposalConversation();
    Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Contos']);
    Book::factory()->withAuthors(['Bruno Lima'])->create(['title' => 'Contos']);

    expect(runProposeAction(['kind' => 'add_to_queue', 'title' => 'Contos']))->toBe([
        'status' => 'ambiguous',
        'matches' => ['Contos', 'Contos'],
        'say' => 'Há mais de um livro com esse nome: Contos; Contos. Qual deles?',
    ])->and(ChatProposal::count())->toBe(0);
});

test('the author tells apart books sharing a title', function () {
    proposalConversation();
    Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Contos']);
    $bruno = Book::factory()->withAuthors(['Bruno Lima'])->create(['title' => 'Contos']);

    expect(runProposeAction(['kind' => 'add_to_queue', 'title' => 'Contos', 'author' => 'bruno']))
        ->toMatchArray(['status' => 'proposed'])
        ->and(ChatProposal::sole()->book_id)->toBe($bruno->id);
});

test('an author who wrote no book with that title leaves the book not found', function () {
    proposalConversation();
    Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Contos']);

    expect(runProposeAction(['kind' => 'add_to_queue', 'title' => 'Contos', 'author' => 'Bruno']))
        ->toMatchArray(['status' => 'not_found']);
});

test('an exact title wins over books whose title only contains it', function () {
    proposalConversation();
    Book::factory()->create(['title' => 'Noites Brancas: volume 2']);
    $exact = Book::factory()->create(['title' => 'Noites Brancas']);

    expect(runProposeAction(['kind' => 'add_to_queue', 'title' => 'noites brancas']))
        ->toMatchArray(['status' => 'proposed'])
        ->and(ChatProposal::sole()->book_id)->toBe($exact->id);
});

test('a proposal keeps the title and author of the book it is about', function () {
    proposalConversation();
    Book::factory()->withAuthors(['Ana Souza', 'Bruno Lima'])->create(['title' => 'Noites Brancas']);

    runProposeAction(['kind' => 'mark_want_to_read', 'title' => 'noites brancas']);

    expect(ChatProposal::sole())->toMatchArray([
        'title' => 'Noites Brancas',
        'author' => 'Ana Souza, Bruno Lima',
    ]);
});

test('a shopping proposal needs no book of the library', function () {
    proposalConversation();

    expect(runProposeAction(['kind' => 'add_to_shopping', 'title' => 'Os Demônios', 'author' => 'Dostoiévski']))
        ->toMatchArray(['status' => 'proposed'])
        ->and(ChatProposal::sole())->toMatchArray([
            'book_id' => null,
            'title' => 'Os Demônios',
            'author' => 'Dostoiévski',
        ]);
});

test('the proposal belongs to the answers stored after the last entry of the conversation', function () {
    $conversation = proposalConversation();
    $conversation->entries()->create(['role' => ChatRole::User, 'content' => 'Oi']);
    $lastEntry = $conversation->entries()->create(['role' => ChatRole::Assistant, 'content' => 'Olá.']);
    Book::factory()->create(['title' => 'Noites Brancas']);

    runProposeAction(['kind' => 'add_to_queue', 'title' => 'Noites Brancas']);

    expect(ChatProposal::sole()->after_entry_id)->toBe($lastEntry->id);
});

test('a proposal made in the first turn of a conversation has no entry to follow', function () {
    proposalConversation();
    Book::factory()->create(['title' => 'Noites Brancas']);

    runProposeAction(['kind' => 'add_to_queue', 'title' => 'Noites Brancas']);

    expect(ChatProposal::sole()->after_entry_id)->toBeNull();
});

test('without a running conversation the proposal is unavailable', function () {
    Book::factory()->create(['title' => 'Noites Brancas']);

    expect(runProposeAction(['kind' => 'add_to_queue', 'title' => 'Noites Brancas']))->toBe([
        'status' => 'unavailable',
        'say' => 'Não consigo propor ações agora.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('a proposal without a valid action or title asks what the user meant', function (array $arguments) {
    proposalConversation();

    expect(runProposeAction($arguments))->toBe([
        'status' => 'invalid',
        'say' => 'Diga qual livro e qual ação.',
    ])->and(ChatProposal::count())->toBe(0);
})->with([
    'no kind' => [['title' => 'Noites Brancas']],
    'no title' => [['kind' => 'add_to_queue']],
    'unknown kind' => [['kind' => 'delete_book', 'title' => 'Noites Brancas']],
    'kind as a list' => [['kind' => ['add_to_queue'], 'title' => 'Noites Brancas']],
    'title as a number' => [['kind' => 'add_to_queue', 'title' => 2026]],
    'blank title' => [['kind' => 'add_to_queue', 'title' => '   ']],
]);

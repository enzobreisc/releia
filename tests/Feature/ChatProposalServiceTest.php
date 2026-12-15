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
use App\Services\ChatProposalService;

function pendingProposal(ProposalKind $kind, ?Book $book = null, string $title = 'Noites Brancas', ?string $author = null): ChatProposal
{
    return ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Conversa'])->id,
        'kind' => $kind,
        'book_id' => $book?->id,
        'title' => $book?->title ?? $title,
        'author' => $author,
    ]);
}

test('confirming a queue proposal adds the book to the end of the queue', function () {
    $queued = Book::factory()->create(['title' => 'Já na fila']);
    QueueItem::create(['book_id' => $queued->id, 'position' => 1, 'added_at' => now()]);
    $book = Book::factory()->create(['title' => 'Noites Brancas']);

    $proposal = pendingProposal(ProposalKind::AddToQueue, $book);
    app(ChatProposalService::class)->confirm($proposal);

    expect(QueueItem::query()->where('book_id', $book->id)->value('position'))->toBe(2)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe(['position' => 2]);
});

test('confirming a shopping proposal adds an online item with its title and author', function () {
    $proposal = pendingProposal(ProposalKind::AddToShopping, null, 'Os Demônios', 'Dostoiévski');

    app(ChatProposalService::class)->confirm($proposal);

    $item = ShoppingItem::sole();
    expect($item)->toMatchArray([
        'title' => 'Os Demônios',
        'author' => 'Dostoiévski',
        'book_id' => null,
    ])->and($item->store_type)->toBe(StoreType::Online)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe(['shopping_item_id' => $item->id]);
});

test('confirming a want to read proposal moves the book to want to read', function () {
    $book = Book::factory()->create(['title' => 'Categorias']);
    $book->readings()->create(['status' => ReadingStatus::Abandoned]);
    $proposal = pendingProposal(ProposalKind::MarkWantToRead, $book);

    app(ChatProposalService::class)->confirm($proposal);

    expect($book->refresh()->currentReading->status)->toBe(ReadingStatus::WantToRead)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe([]);
});

test('confirming a proposal twice writes once', function () {
    $book = Book::factory()->create(['title' => 'Noites Brancas']);
    $proposal = pendingProposal(ProposalKind::AddToQueue, $book);

    app(ChatProposalService::class)->confirm($proposal);
    app(ChatProposalService::class)->confirm($proposal);

    expect(QueueItem::count())->toBe(1);
});

test('confirming a proposal for a book that got queued meanwhile does not queue it again', function () {
    $book = Book::factory()->create(['title' => 'Noites Brancas']);
    $proposal = pendingProposal(ProposalKind::AddToQueue, $book);
    QueueItem::create(['book_id' => $book->id, 'position' => 1, 'added_at' => now()]);

    app(ChatProposalService::class)->confirm($proposal);

    expect(QueueItem::count())->toBe(1)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe(['position' => 1]);
});

test('confirming a shopping proposal for an item already on the list does not add it again', function () {
    $item = ShoppingItem::create(['title' => 'Os Demônios', 'author' => '', 'store_type' => StoreType::Online]);
    $proposal = pendingProposal(ProposalKind::AddToShopping, null, 'os demonios');

    app(ChatProposalService::class)->confirm($proposal);

    expect(ShoppingItem::count())->toBe(1)
        ->and($proposal->refresh()->result)->toBe(['shopping_item_id' => $item->id]);
});

test('confirming a proposal whose book was removed discards it without writing', function () {
    $book = Book::factory()->create(['title' => 'Noites Brancas']);
    $proposal = pendingProposal(ProposalKind::AddToQueue, $book);
    $book->delete();

    app(ChatProposalService::class)->confirm($proposal->refresh());

    expect(QueueItem::count())->toBe(0)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Discarded)
        ->result->toBe(['reason' => ChatProposalService::REASON_BOOK_MISSING]);
});

test('confirming a want to read proposal for a book already being read discards it and leaves the reading alone', function () {
    $book = Book::factory()->create(['title' => 'Categorias']);
    $book->readings()->create(['status' => ReadingStatus::Reading, 'started_at' => now()]);
    $proposal = pendingProposal(ProposalKind::MarkWantToRead, $book);

    app(ChatProposalService::class)->confirm($proposal);

    expect($book->refresh()->currentReading->status)->toBe(ReadingStatus::Reading)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Discarded)
        ->result->toBe(['reason' => ChatProposalService::REASON_NO_LONGER_APPLICABLE]);
});

test('confirming a want to read proposal for a book already read does not start a reread', function () {
    $book = Book::factory()->create(['title' => 'Categorias']);
    $book->readings()->create(['status' => ReadingStatus::Read, 'started_at' => now(), 'finished_at' => now()]);
    $proposal = pendingProposal(ProposalKind::MarkWantToRead, $book);

    app(ChatProposalService::class)->confirm($proposal);

    expect($book->readings()->count())->toBe(1)
        ->and($book->refresh()->currentReading->status)->toBe(ReadingStatus::Read)
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::Discarded);
});

test('discarding a pending proposal leaves the library as it is', function () {
    $book = Book::factory()->create(['title' => 'Noites Brancas']);
    $proposal = pendingProposal(ProposalKind::AddToQueue, $book);

    app(ChatProposalService::class)->discard($proposal);

    expect($proposal->refresh()->status)->toBe(ProposalStatus::Discarded)
        ->and(QueueItem::count())->toBe(0);
});

test('discarding a confirmed proposal keeps it confirmed', function () {
    $book = Book::factory()->create(['title' => 'Noites Brancas']);
    $proposal = pendingProposal(ProposalKind::AddToQueue, $book);
    app(ChatProposalService::class)->confirm($proposal);

    app(ChatProposalService::class)->discard($proposal->refresh());

    expect($proposal->refresh()->status)->toBe(ProposalStatus::Confirmed);
});

test('confirming many only applies the pending proposals', function () {
    $first = Book::factory()->create(['title' => 'Primeiro']);
    $second = Book::factory()->create(['title' => 'Segundo']);
    $done = pendingProposal(ProposalKind::AddToQueue, $first);
    app(ChatProposalService::class)->confirm($done);
    $pending = pendingProposal(ProposalKind::AddToQueue, $second);

    $confirmed = app(ChatProposalService::class)->confirmMany([$done->id, $pending->id]);

    expect($pending->refresh()->status)->toBe(ProposalStatus::Confirmed)
        ->and($done->refresh()->result)->toBe(['position' => 1])
        ->and(QueueItem::count())->toBe(2)
        ->and($confirmed->pluck('id')->all())->toBe([$pending->id]);
});

test('confirming many returns nothing when the proposals were removed meanwhile', function () {
    $book = Book::factory()->create(['title' => 'Noites Brancas']);
    $proposal = pendingProposal(ProposalKind::AddToQueue, $book);
    $book->delete();

    $confirmed = app(ChatProposalService::class)->confirmMany([$proposal->id]);

    expect($confirmed)->toBeEmpty()
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::Discarded);
});

test('deleting pending proposals after a turn start keeps the older and the confirmed ones', function () {
    $conversation = ChatConversation::create(['title' => 'Compras']);
    $older = ChatProposal::create(['chat_conversation_id' => $conversation->id, 'kind' => ProposalKind::AddToShopping, 'title' => 'Dom Casmurro']);
    $latestProposalId = ChatProposal::latestId();
    $confirmed = ChatProposal::create(['chat_conversation_id' => $conversation->id, 'kind' => ProposalKind::AddToShopping, 'title' => 'Iracema']);
    app(ChatProposalService::class)->confirm($confirmed);
    $orphan = ChatProposal::create(['chat_conversation_id' => $conversation->id, 'kind' => ProposalKind::AddToShopping, 'title' => 'Ubirajara']);
    $otherConversation = ChatProposal::create(['chat_conversation_id' => ChatConversation::create(['title' => 'Outra'])->id, 'kind' => ProposalKind::AddToShopping, 'title' => 'Senhora']);

    app(ChatProposalService::class)->deletePendingAfter($conversation, $latestProposalId);

    expect(ChatProposal::query()->orderBy('id')->pluck('id')->all())
        ->toBe([$older->id, $confirmed->id, $otherConversation->id])
        ->and(ChatProposal::query()->find($orphan->id))->toBeNull();
});

test('discarding many leaves the confirmed proposals alone', function () {
    $book = Book::factory()->create(['title' => 'Noites Brancas']);
    $confirmed = pendingProposal(ProposalKind::AddToQueue, $book);
    app(ChatProposalService::class)->confirm($confirmed);
    $pending = pendingProposal(ProposalKind::AddToShopping, null, 'Os Demônios');

    app(ChatProposalService::class)->discardMany([$confirmed->id, $pending->id]);

    expect($confirmed->refresh()->status)->toBe(ProposalStatus::Confirmed)
        ->and($pending->refresh()->status)->toBe(ProposalStatus::Discarded);
});

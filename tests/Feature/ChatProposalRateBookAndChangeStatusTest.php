<?php

use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Enums\ReadingStatus;
use App\Http\Presenters\ChatPresenter;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatProposal;
use App\Services\Ai\Chat\ChatRole;
use App\Services\ChatProposalService;

function proposalWithPayload(ProposalKind $kind, Book $book, array $payload): ChatProposal
{
    return ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Conversa'])->id,
        'kind' => $kind,
        'book_id' => $book->id,
        'title' => $book->title,
        'payload' => $payload,
    ]);
}

function readingBook(ReadingStatus $status, ?int $rating = null): Book
{
    $book = Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Noites Brancas']);
    $book->readings()->create(['status' => $status, 'started_at' => now(), 'rating' => $rating]);

    return $book;
}

test('confirming a rating writes it to the reading of the book', function () {
    $book = ratedBook('Noites Brancas', 'Ana Souza', 3);
    $proposal = proposalWithPayload(ProposalKind::RateBook, $book, ['rating' => 5]);

    app(ChatProposalService::class)->confirm($proposal);

    expect($book->currentReading->refresh()->rating)->toBe(5)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe(['rating' => 5]);
});

test('confirming a rating for a book no longer read discards it and writes nothing', function () {
    $book = readingBook(ReadingStatus::Reading);
    $proposal = proposalWithPayload(ProposalKind::RateBook, $book, ['rating' => 5]);

    app(ChatProposalService::class)->confirm($proposal);

    expect($book->currentReading->refresh()->rating)->toBeNull()
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Discarded)
        ->result->toBe(['reason' => ChatProposalService::REASON_NO_LONGER_APPLICABLE]);
});

test('confirming a rating the reading already has is confirmed without writing again', function () {
    $book = ratedBook('Noites Brancas', 'Ana Souza', 5);
    $proposal = proposalWithPayload(ProposalKind::RateBook, $book, ['rating' => 5]);

    app(ChatProposalService::class)->confirm($proposal);

    expect($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe([]);
});

test('confirming a rating outside the scale in the stored row discards it and writes nothing', function () {
    $book = ratedBook('Noites Brancas', 'Ana Souza', 3);
    $proposal = proposalWithPayload(ProposalKind::RateBook, $book, ['rating' => 9]);

    app(ChatProposalService::class)->confirm($proposal);

    expect($book->currentReading->refresh()->rating)->toBe(3)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Discarded)
        ->result->toBe(['reason' => ChatProposalService::REASON_NO_LONGER_APPLICABLE]);
});

test('confirming a rating whose book was removed discards it as missing', function () {
    $book = ratedBook('Noites Brancas', 'Ana Souza', 3);
    $proposal = proposalWithPayload(ProposalKind::RateBook, $book, ['rating' => 5]);
    $book->delete();

    app(ChatProposalService::class)->confirm($proposal->refresh());

    expect($proposal->refresh())
        ->status->toBe(ProposalStatus::Discarded)
        ->result->toBe(['reason' => ChatProposalService::REASON_BOOK_MISSING]);
});

test('confirming a status change moves the book to that status through the reading service', function () {
    $book = readingBook(ReadingStatus::Reading);
    $proposal = proposalWithPayload(ProposalKind::ChangeStatus, $book, ['status' => 'abandoned']);

    app(ChatProposalService::class)->confirm($proposal);

    expect($book->currentReading->refresh()->status)->toBe(ReadingStatus::Abandoned)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe(['status' => 'abandoned']);
});

test('confirming a status change for a book that was read since the proposal discards it', function () {
    $book = ratedBook('Noites Brancas', 'Ana Souza', 4);
    $proposal = proposalWithPayload(ProposalKind::ChangeStatus, $book, ['status' => 'reading']);

    app(ChatProposalService::class)->confirm($proposal);

    expect($book->currentReading->refresh()->status)->toBe(ReadingStatus::Read)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Discarded)
        ->result->toBe(['reason' => ChatProposalService::REASON_NO_LONGER_APPLICABLE]);
});

test('confirming a status change to the status the book already has is confirmed without writing', function () {
    $book = readingBook(ReadingStatus::Reading);
    $proposal = proposalWithPayload(ProposalKind::ChangeStatus, $book, ['status' => 'reading']);

    app(ChatProposalService::class)->confirm($proposal);

    expect($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe([]);
});

test('confirming a status change with a status outside the options in the stored row discards it', function () {
    $book = readingBook(ReadingStatus::Reading);
    $proposal = proposalWithPayload(ProposalKind::ChangeStatus, $book, ['status' => 'want_to_read']);

    app(ChatProposalService::class)->confirm($proposal);

    expect($book->currentReading->refresh()->status)->toBe(ReadingStatus::Reading)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Discarded)
        ->result->toBe(['reason' => ChatProposalService::REASON_NO_LONGER_APPLICABLE]);
});

/** @return array<string, mixed> the card of the proposal in the answer that follows its question */
function proposalCardFor(ProposalKind $kind, array $payload, ProposalStatus $status): array
{
    $conversation = ChatConversation::create(['title' => 'Avaliações']);
    $question = $conversation->entries()->create(['role' => ChatRole::User, 'content' => 'Avalia Noites Brancas']);
    $conversation->entries()->create(['role' => ChatRole::Tool, 'content' => '{}', 'tool_name' => 'propose_action']);
    $conversation->entries()->create(['role' => ChatRole::Assistant, 'content' => 'Posso fazer isso.']);

    ChatProposal::create([
        'chat_conversation_id' => $conversation->id,
        'after_entry_id' => $question->id,
        'kind' => $kind,
        'title' => 'Noites Brancas',
        'payload' => $payload,
        'status' => $status,
    ]);

    return ChatPresenter::messages($conversation->entries, $conversation->proposals)[1]['proposals'][0];
}

test('a pending rating shows the rating it would record', function () {
    expect(proposalCardFor(ProposalKind::RateBook, ['rating' => 4], ProposalStatus::Pending))
        ->toMatchArray(['label' => 'Avaliar livro', 'detail' => 'Nota 4 de 5']);
});

test('a confirmed rating keeps showing the rating it recorded', function () {
    expect(proposalCardFor(ProposalKind::RateBook, ['rating' => 4], ProposalStatus::Confirmed))
        ->toMatchArray(['status' => 'confirmed', 'detail' => 'Nota 4 de 5']);
});

test('a discarded rating shows no detail', function () {
    expect(proposalCardFor(ProposalKind::RateBook, ['rating' => 4], ProposalStatus::Discarded))
        ->toMatchArray(['status' => 'discarded', 'detail' => null]);
});

test('a pending status change shows the status it would set', function () {
    expect(proposalCardFor(ProposalKind::ChangeStatus, ['status' => 'abandoned'], ProposalStatus::Pending))
        ->toMatchArray(['label' => 'Mudar o status de leitura', 'detail' => 'Abandonado']);
});

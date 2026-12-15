<?php

use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\ChatProposal;

test('proposing a rating records a pending proposal and leaves the rating of the reading alone', function () {
    proposalConversation();
    $book = ratedBook('Noites Brancas', 'Ana Souza', 3);

    $result = runProposeAction(['kind' => 'rate_book', 'title' => 'Noites Brancas', 'rating' => 5]);

    expect($result['status'])->toBe('proposed')
        ->and($book->currentReading->refresh()->rating)->toBe(3);

    expect(ChatProposal::sole())
        ->kind->toBe(ProposalKind::RateBook)
        ->status->toBe(ProposalStatus::Pending)
        ->payload->toBe(['rating' => 5]);
});

test('a rating sent as digits is accepted', function () {
    proposalConversation();
    ratedBook('Noites Brancas', 'Ana Souza', 3);

    $result = runProposeAction(['kind' => 'rate_book', 'title' => 'Noites Brancas', 'rating' => '4']);

    expect($result['status'])->toBe('proposed')
        ->and(ChatProposal::sole()->payload)->toBe(['rating' => 4]);
});

test('a rating outside the scale or missing is refused with the scale and proposes nothing', function (array $arguments) {
    proposalConversation();
    ratedBook('Noites Brancas', 'Ana Souza', 3);

    $result = runProposeAction(['kind' => 'rate_book', 'title' => 'Noites Brancas', ...$arguments]);

    expect($result)->toBe(['status' => 'invalid', 'say' => 'A nota vai de 1 a 5.'])
        ->and(ChatProposal::count())->toBe(0);
})->with([
    'above the scale' => [['rating' => 9]],
    'below the scale' => [['rating' => 0]],
    'not a number' => [['rating' => 'cinco']],
    'missing' => [[]],
]);

test('proposing a rating for a book being read is refused', function () {
    proposalConversation();
    $book = Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Noites Brancas']);
    $book->readings()->create(['status' => ReadingStatus::Reading, 'started_at' => now()]);

    $result = runProposeAction(['kind' => 'rate_book', 'title' => 'Noites Brancas', 'rating' => 5]);

    expect($result)->toBe([
        'status' => 'not_applicable',
        'say' => 'Só dá para avaliar um livro lido ou abandonado.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('proposing the rating a read book already has is reported as already done', function () {
    proposalConversation();
    ratedBook('Noites Brancas', 'Ana Souza', 4);

    $result = runProposeAction(['kind' => 'rate_book', 'title' => 'Noites Brancas', 'rating' => 4]);

    expect($result)->toBe([
        'status' => 'already_exists',
        'say' => '"Noites Brancas" já tem essa nota. Nada a propor.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('a rating correction discards the pending rating it replaces', function () {
    proposalConversation();
    ratedBook('Noites Brancas', 'Ana Souza', 1);

    runProposeAction(['kind' => 'rate_book', 'title' => 'Noites Brancas', 'rating' => 3]);
    runProposeAction(['kind' => 'rate_book', 'title' => 'Noites Brancas', 'rating' => 5]);

    $proposals = ChatProposal::query()->orderBy('id')->get();
    expect($proposals)->toHaveCount(2)
        ->and($proposals[0])
        ->status->toBe(ProposalStatus::Discarded)
        ->and($proposals[1])
        ->status->toBe(ProposalStatus::Pending)
        ->payload->toBe(['rating' => 5]);
});

test('proposing a rating for a book not in the library is reported as not found', function () {
    proposalConversation();

    $result = runProposeAction(['kind' => 'rate_book', 'title' => 'Noites Brancas', 'rating' => 5]);

    expect($result['status'])->toBe('not_found')
        ->and(ChatProposal::count())->toBe(0);
});

test('proposing a status outside the reading statuses is refused with the options', function (array $arguments) {
    proposalConversation();
    Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Noites Brancas']);

    $result = runProposeAction(['kind' => 'change_status', 'title' => 'Noites Brancas', ...$arguments]);

    expect($result)->toBe(['status' => 'invalid', 'say' => 'Diga o novo status: lendo, lido ou abandonado.'])
        ->and(ChatProposal::count())->toBe(0);
})->with([
    'want to read is its own action' => [['status' => 'want_to_read']],
    'unknown' => [['status' => 'pausado']],
    'missing' => [[]],
]);

test('proposing a status change records a pending proposal and leaves the reading alone', function () {
    proposalConversation();
    $book = Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Noites Brancas']);
    $book->readings()->create(['status' => ReadingStatus::Reading, 'started_at' => now()]);

    $result = runProposeAction(['kind' => 'change_status', 'title' => 'Noites Brancas', 'status' => 'abandoned']);

    expect($result['status'])->toBe('proposed')
        ->and($book->currentReading->refresh()->status)->toBe(ReadingStatus::Reading);

    expect(ChatProposal::sole())
        ->kind->toBe(ProposalKind::ChangeStatus)
        ->status->toBe(ProposalStatus::Pending)
        ->payload->toBe(['status' => 'abandoned']);
});

test('proposing a status change for a read book is refused', function () {
    proposalConversation();
    ratedBook('Noites Brancas', 'Ana Souza', 5);

    $result = runProposeAction(['kind' => 'change_status', 'title' => 'Noites Brancas', 'status' => 'reading']);

    expect($result)->toBe([
        'status' => 'not_applicable',
        'say' => 'Você já leu "Noites Brancas". Não mudo o status de um livro lido.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('proposing the status a book already has is reported as already done', function () {
    proposalConversation();
    $book = Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Noites Brancas']);
    $book->readings()->create(['status' => ReadingStatus::Reading, 'started_at' => now()]);

    $result = runProposeAction(['kind' => 'change_status', 'title' => 'Noites Brancas', 'status' => 'reading']);

    expect($result)->toBe([
        'status' => 'already_exists',
        'say' => '"Noites Brancas" já está com esse status. Nada a propor.',
    ])->and(ChatProposal::count())->toBe(0);
});

<?php

use App\Enums\NoteKind;
use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Http\Requests\InputLimits;
use App\Models\Book;
use App\Models\ChatProposal;
use App\Models\Note;
use App\Models\Setting;
use App\Services\GoalService;

beforeEach(function () {
    $this->book = Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Noites Brancas']);
});

test('proposing a note records a pending proposal and writes no note', function () {
    proposalConversation();

    $result = runProposeAction(['kind' => 'add_note', 'title' => 'Noites Brancas', 'note' => 'Um trecho bonito.', 'note_kind' => 'quote', 'page' => 42]);

    expect($result['status'])->toBe('proposed')
        ->and(Note::count())->toBe(0);
    expect(ChatProposal::sole())
        ->kind->toBe(ProposalKind::AddNote)
        ->status->toBe(ProposalStatus::Pending)
        ->book_id->toBe($this->book->id)
        ->payload->toBe(['body' => 'Um trecho bonito.', 'note_kind' => 'quote', 'page' => 42]);
});

test('a note without a kind is proposed as a reflection and without a page', function () {
    proposalConversation();

    runProposeAction(['kind' => 'add_note', 'title' => 'Noites Brancas', 'note' => 'Penso que ela mente.']);

    expect(ChatProposal::sole()->payload)->toBe(['body' => 'Penso que ela mente.', 'note_kind' => NoteKind::Reflection->value, 'page' => null]);
});

test('a note that is missing, blank or too long is refused and proposes nothing', function (array $arguments) {
    proposalConversation();

    $result = runProposeAction(['kind' => 'add_note', 'title' => 'Noites Brancas', ...$arguments]);

    expect($result)->toBe(['status' => 'invalid', 'say' => 'Diga o texto da nota.'])
        ->and(ChatProposal::count())->toBe(0);
})->with([
    'missing' => [[]],
    'blank' => [['note' => '   ']],
    'longer than the limit' => [['note' => str_repeat('a', InputLimits::NOTE_BODY_MAX + 1)]],
]);

test('a note with a page out of range or an unknown kind is refused and proposes nothing', function (array $arguments) {
    proposalConversation();

    $result = runProposeAction(['kind' => 'add_note', 'title' => 'Noites Brancas', 'note' => 'Um trecho.', ...$arguments]);

    expect($result)->toBe(['status' => 'invalid', 'say' => 'Diga o texto da nota.'])
        ->and(ChatProposal::count())->toBe(0);
})->with([
    'page above the limit' => [['page' => InputLimits::NOTE_PAGE_MAX + 1]],
    'page not a number' => [['page' => 'trinta']],
    'unknown kind' => [['note_kind' => 'opiniao']],
]);

test('a note on a book that is not in the library is not found and proposes nothing', function () {
    proposalConversation();

    $result = runProposeAction(['kind' => 'add_note', 'title' => 'Livro Inexistente', 'note' => 'Um trecho.']);

    expect($result['status'])->toBe('not_found')
        ->and(ChatProposal::count())->toBe(0);
});

test('proposing the same note twice reports that it is already waiting for confirmation', function () {
    proposalConversation();
    runProposeAction(['kind' => 'add_note', 'title' => 'Noites Brancas', 'note' => 'Um trecho.']);

    $result = runProposeAction(['kind' => 'add_note', 'title' => 'Noites Brancas', 'note' => 'Um trecho.']);

    expect($result)->toBe(['status' => 'already_exists', 'say' => 'Já propus isso. Aguardando a confirmação.'])
        ->and(ChatProposal::count())->toBe(1);
});

test('a corrected note discards the pending note it replaces', function () {
    proposalConversation();
    runProposeAction(['kind' => 'add_note', 'title' => 'Noites Brancas', 'note' => 'Texto errado.']);

    runProposeAction(['kind' => 'add_note', 'title' => 'Noites Brancas', 'note' => 'Texto certo.']);

    expect(ChatProposal::where('status', ProposalStatus::Pending)->sole()->payload['body'])->toBe('Texto certo.')
        ->and(ChatProposal::where('status', ProposalStatus::Discarded)->count())->toBe(1);
});

test('a note without a book title is refused', function () {
    proposalConversation();

    $result = runProposeAction(['kind' => 'add_note', 'note' => 'Um trecho.']);

    expect($result)->toBe(['status' => 'invalid', 'say' => 'Diga qual livro e qual ação.'])
        ->and(ChatProposal::count())->toBe(0);
});

test('proposing a yearly and daily goal records one pending proposal and changes no goal', function () {
    proposalConversation();
    Setting::put(GoalService::YEARLY_SETTING, 10);

    $result = runProposeAction(['kind' => 'set_goal', 'yearly_goal' => 12, 'daily_goal' => 30]);

    expect($result['status'])->toBe('proposed')
        ->and(app(GoalService::class)->yearly())->toBe(10);
    expect(ChatProposal::sole())
        ->kind->toBe(ProposalKind::SetGoal)
        ->status->toBe(ProposalStatus::Pending)
        ->book_id->toBeNull()
        ->title->toBe('')
        ->payload->toBe(['yearly' => 12, 'daily' => 30]);
});

test('a goal sent as digits is accepted and keeps only the value given', function () {
    proposalConversation();

    runProposeAction(['kind' => 'set_goal', 'daily_goal' => '25']);

    expect(ChatProposal::sole()->payload)->toBe(['daily' => 25]);
});

test('a goal with no value, a value out of range or not a number is refused and proposes nothing', function (array $arguments) {
    proposalConversation();

    $result = runProposeAction(['kind' => 'set_goal', ...$arguments]);

    expect($result)->toBe([
        'status' => 'invalid',
        'say' => 'Diga a meta: livros por ano e/ou páginas por dia, de 1 a 999 livros e de 1 a 2000 páginas.',
    ])->and(ChatProposal::count())->toBe(0);
})->with([
    'no value' => [[]],
    'yearly above the limit' => [['yearly_goal' => InputLimits::YEARLY_GOAL_MAX + 1]],
    'daily above the limit' => [['daily_goal' => InputLimits::DAILY_GOAL_MAX + 1]],
    'yearly not a number' => [['yearly_goal' => 'doze']],
    'yearly valid but daily not a number' => [['yearly_goal' => 12, 'daily_goal' => 'muito']],
]);

test('a goal equal to the current one is reported as already set', function () {
    proposalConversation();
    Setting::put(GoalService::YEARLY_SETTING, 12);

    $result = runProposeAction(['kind' => 'set_goal', 'yearly_goal' => 12]);

    expect($result)->toBe(['status' => 'already_exists', 'say' => 'Essa meta já está definida. Nada a propor.'])
        ->and(ChatProposal::count())->toBe(0);
});

test('a corrected goal discards the pending goal it replaces', function () {
    proposalConversation();
    runProposeAction(['kind' => 'set_goal', 'yearly_goal' => 12]);

    runProposeAction(['kind' => 'set_goal', 'yearly_goal' => 15]);

    expect(ChatProposal::where('status', ProposalStatus::Pending)->sole()->payload)->toBe(['yearly' => 15])
        ->and(ChatProposal::where('status', ProposalStatus::Discarded)->count())->toBe(1);
});

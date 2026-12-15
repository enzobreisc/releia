<?php

use App\Enums\NoteKind;
use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Http\Presenters\ChatPresenter;
use App\Http\Requests\InputLimits;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatProposal;
use App\Models\Note;
use App\Models\Setting;
use App\Services\Ai\Chat\ChatRole;
use App\Services\ChatProposalService;
use App\Services\GoalService;

/** @param array<string, mixed> $attributes */
function storedProposal(ProposalKind $kind, array $attributes): ChatProposal
{
    return ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Conversa'])->id,
        'kind' => $kind,
        ...$attributes,
    ]);
}

/** @return array<string, mixed> the card of the proposal in the answer that follows its question */
function presentedCardOf(ProposalKind $kind, string $title, array $payload, ProposalStatus $status): array
{
    $conversation = ChatConversation::create(['title' => 'Anotações']);
    $question = $conversation->entries()->create(['role' => ChatRole::User, 'content' => 'Anota isso']);
    $conversation->entries()->create(['role' => ChatRole::Tool, 'content' => '{}', 'tool_name' => 'propose_action']);
    $conversation->entries()->create(['role' => ChatRole::Assistant, 'content' => 'Posso fazer isso.']);

    ChatProposal::create([
        'chat_conversation_id' => $conversation->id,
        'after_entry_id' => $question->id,
        'kind' => $kind,
        'title' => $title,
        'payload' => $payload,
        'status' => $status,
    ]);

    return ChatPresenter::messages($conversation->entries, $conversation->proposals)[1]['proposals'][0];
}

beforeEach(function () {
    $this->book = Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Noites Brancas']);
});

test('confirming a note adds it to the book with its kind and page', function () {
    $proposal = storedProposal(ProposalKind::AddNote, [
        'book_id' => $this->book->id,
        'title' => $this->book->title,
        'payload' => ['body' => 'Uma frase marcante.', 'note_kind' => NoteKind::Quote->value, 'page' => 42],
    ]);

    app(ChatProposalService::class)->confirm($proposal);

    expect(Note::sole())
        ->book_id->toBe($this->book->id)
        ->kind->toBe(NoteKind::Quote)
        ->body_md->toBe('Uma frase marcante.')
        ->page->toBe(42);
    expect($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe(['note_id' => Note::sole()->id]);
});

test('confirming a note without a page leaves the page empty', function () {
    $proposal = storedProposal(ProposalKind::AddNote, [
        'book_id' => $this->book->id,
        'title' => $this->book->title,
        'payload' => ['body' => 'Sem página.', 'note_kind' => NoteKind::Reflection->value, 'page' => null],
    ]);

    app(ChatProposalService::class)->confirm($proposal);

    expect(Note::sole()->page)->toBeNull();
});

test('confirming a note for a book that was removed discards it as missing and writes nothing', function () {
    $proposal = storedProposal(ProposalKind::AddNote, [
        'title' => 'Noites Brancas',
        'payload' => ['body' => 'Sem livro.', 'note_kind' => NoteKind::Reflection->value, 'page' => null],
    ]);

    app(ChatProposalService::class)->confirm($proposal);

    expect(Note::count())->toBe(0)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Discarded)
        ->result->toBe(['reason' => ChatProposalService::REASON_BOOK_MISSING]);
});

test('a note longer than the limit stored in the row is discarded on confirm and nothing is written', function () {
    $proposal = storedProposal(ProposalKind::AddNote, [
        'book_id' => $this->book->id,
        'title' => $this->book->title,
        'payload' => ['body' => str_repeat('a', InputLimits::NOTE_BODY_MAX + 1), 'note_kind' => NoteKind::Reflection->value, 'page' => null],
    ]);

    app(ChatProposalService::class)->confirm($proposal);

    expect(Note::count())->toBe(0)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Discarded)
        ->result->toBe(['reason' => ChatProposalService::REASON_NO_LONGER_APPLICABLE]);
});

test('a note with a page out of range in the row is discarded on confirm and nothing is written', function () {
    $proposal = storedProposal(ProposalKind::AddNote, [
        'book_id' => $this->book->id,
        'title' => $this->book->title,
        'payload' => ['body' => 'Página errada.', 'note_kind' => NoteKind::Excerpt->value, 'page' => InputLimits::NOTE_PAGE_MAX + 1],
    ]);

    app(ChatProposalService::class)->confirm($proposal);

    expect(Note::count())->toBe(0)
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::Discarded);
});

test('confirming a goal sets only the goal the user gave and keeps the other', function () {
    Setting::put(GoalService::YEARLY_SETTING, 10);
    Setting::put(GoalService::DAILY_SETTING, 20);
    $proposal = storedProposal(ProposalKind::SetGoal, ['title' => '', 'payload' => ['daily' => 30]]);

    app(ChatProposalService::class)->confirm($proposal);

    expect(app(GoalService::class))
        ->yearly()->toBe(10)
        ->daily()->toBe(30);
    expect($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe(['yearly' => 10, 'daily' => 30]);
});

test('confirming a goal that is already set is confirmed without changing it', function () {
    Setting::put(GoalService::YEARLY_SETTING, 12);
    $proposal = storedProposal(ProposalKind::SetGoal, ['title' => '', 'payload' => ['yearly' => 12]]);

    app(ChatProposalService::class)->confirm($proposal);

    expect($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe([]);
});

test('confirming a goal with a value out of range in the row is discarded and the goal is kept', function () {
    Setting::put(GoalService::YEARLY_SETTING, 10);
    $proposal = storedProposal(ProposalKind::SetGoal, ['title' => '', 'payload' => ['yearly' => InputLimits::YEARLY_GOAL_MAX + 1]]);

    app(ChatProposalService::class)->confirm($proposal);

    expect(app(GoalService::class)->yearly())->toBe(10)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Discarded)
        ->result->toBe(['reason' => ChatProposalService::REASON_NO_LONGER_APPLICABLE]);
});

test('confirming a goal with no value in the row is discarded and writes nothing', function () {
    Setting::put(GoalService::DAILY_SETTING, 20);
    $proposal = storedProposal(ProposalKind::SetGoal, ['title' => '', 'payload' => []]);

    app(ChatProposalService::class)->confirm($proposal);

    expect(app(GoalService::class)->daily())->toBe(20)
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::Discarded);
});

test('a pending note shows the start of its text as the detail', function () {
    expect(presentedCardOf(ProposalKind::AddNote, 'Noites Brancas', ['body' => str_repeat('a', 100), 'note_kind' => 'reflection', 'page' => null], ProposalStatus::Pending))
        ->toMatchArray(['label' => 'Adicionar nota', 'detail' => str_repeat('a', 80).'...']);
});

test('a discarded note shows no detail', function () {
    expect(presentedCardOf(ProposalKind::AddNote, 'Noites Brancas', ['body' => 'Uma frase.', 'note_kind' => 'quote', 'page' => null], ProposalStatus::Discarded))
        ->toMatchArray(['status' => 'discarded', 'detail' => null]);
});

test('a goal card is named after the reading goal and lists the values it sets', function () {
    expect(presentedCardOf(ProposalKind::SetGoal, '', ['yearly' => 12, 'daily' => 30], ProposalStatus::Pending))
        ->toMatchArray(['label' => 'Definir meta de leitura', 'title' => 'Meta de leitura', 'detail' => '12 livros por ano, 30 páginas por dia']);
});

test('a goal of one book and one page reads in the singular', function () {
    expect(presentedCardOf(ProposalKind::SetGoal, '', ['yearly' => 1, 'daily' => 1], ProposalStatus::Pending))
        ->toMatchArray(['detail' => '1 livro por ano, 1 página por dia']);
});

test('a goal with only the daily value shows only that value', function () {
    expect(presentedCardOf(ProposalKind::SetGoal, '', ['daily' => 25], ProposalStatus::Confirmed))
        ->toMatchArray(['detail' => '25 páginas por dia']);
});

test('a discarded goal shows no detail', function () {
    expect(presentedCardOf(ProposalKind::SetGoal, '', ['yearly' => 12], ProposalStatus::Discarded))
        ->toMatchArray(['detail' => null]);
});

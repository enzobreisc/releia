<?php

use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatProposal;
use App\Models\Note;
use App\Models\QueueItem;
use App\Models\Recommendation;
use App\Models\ShoppingItem;
use App\Services\Ai\Chat\ChatModel;
use App\Services\GoalService;
use Illuminate\Support\Carbon;
use Tests\Support\ScriptedChatModel;

beforeEach(function () {
    Carbon::setTestNow('2026-12-14 10:00:00');
    app()->instance(ChatModel::class, new ScriptedChatModel([]));
});

afterEach(fn () => Carbon::setTestNow());

function queueProposal(string $title = 'Noites Brancas'): ChatProposal
{
    $book = Book::factory()->create(['title' => $title]);

    return ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Fila'])->id,
        'kind' => ProposalKind::AddToQueue,
        'book_id' => $book->id,
        'title' => $title,
    ]);
}

function shoppingProposal(string $title = 'Os Demônios'): ChatProposal
{
    return ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Compras'])->id,
        'kind' => ProposalKind::AddToShopping,
        'title' => $title,
        'author' => 'Dostoiévski',
    ]);
}

test('confirming a queue proposal adds the book and shows the queue toast', function () {
    $proposal = queueProposal();

    $this->post(route('assistant.proposals.confirm'), ['ids' => [$proposal->id]])
        ->assertRedirect()
        ->assertSessionHas('toast.title', 'Adicionado à fila.');

    expect(QueueItem::count())->toBe(1)
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::Confirmed);
});

test('confirming a shopping proposal shows the shopping toast', function () {
    $proposal = shoppingProposal();

    $this->post(route('assistant.proposals.confirm'), ['ids' => [$proposal->id]])
        ->assertSessionHas('toast.title', 'Adicionado às compras.');

    expect(ShoppingItem::count())->toBe(1);
});

test('confirming proposals of different kinds shows the generic toast', function () {
    $queue = queueProposal();
    $shopping = shoppingProposal();

    $this->post(route('assistant.proposals.confirm'), ['ids' => [$queue->id, $shopping->id]])
        ->assertSessionHas('toast.title', 'Propostas confirmadas.');

    expect(ChatProposal::query()->where('status', ProposalStatus::Confirmed)->count())->toBe(2);
});

test('confirming a proposal that is no longer pending shows no toast and writes nothing', function () {
    $proposal = queueProposal();
    $proposal->forceFill(['status' => ProposalStatus::Discarded])->save();

    $this->post(route('assistant.proposals.confirm'), ['ids' => [$proposal->id]])
        ->assertRedirect()
        ->assertSessionMissing('toast');

    expect(QueueItem::count())->toBe(0);
});

test('discarding proposals marks them discarded and redirects back', function () {
    $proposal = queueProposal();

    $this->post(route('assistant.proposals.discard'), ['ids' => [$proposal->id]])
        ->assertRedirect();

    expect($proposal->refresh()->status)->toBe(ProposalStatus::Discarded)
        ->and(QueueItem::count())->toBe(0);
});

test('confirming needs at least one proposal', function () {
    $this->post(route('assistant.proposals.confirm'), ['ids' => []])
        ->assertSessionHasErrors('ids');
});

test('confirming accepts at most ten proposals', function () {
    $ids = array_map(fn () => shoppingProposal()->id, range(1, 11));

    $this->post(route('assistant.proposals.confirm'), ['ids' => $ids])
        ->assertSessionHasErrors('ids');

    expect(ShoppingItem::count())->toBe(0);
});

test('confirming an unknown proposal is refused', function () {
    $this->post(route('assistant.proposals.confirm'), ['ids' => [999]])
        ->assertSessionHasErrors('ids.0');
});

test('discarding an unknown proposal is refused', function () {
    $this->post(route('assistant.proposals.discard'), ['ids' => [999]])
        ->assertSessionHasErrors('ids.0');
});

test('confirming a proposal whose book was removed shows an error toast and writes nothing', function () {
    $proposal = queueProposal();
    $proposal->book->delete();

    $this->post(route('assistant.proposals.confirm'), ['ids' => [$proposal->id]])
        ->assertRedirect()
        ->assertSessionHas('toast.kind', 'error')
        ->assertSessionHas('toast.title', 'Não foi possível confirmar: o livro não existe mais.');

    expect(QueueItem::count())->toBe(0)
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::Discarded);
});

test('confirming a want to read proposal for a book already being read shows that it no longer applies', function () {
    $book = Book::factory()->create(['title' => 'Categorias']);
    $book->readings()->create(['status' => ReadingStatus::Reading, 'started_at' => now()]);
    $proposal = ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Leitura'])->id,
        'kind' => ProposalKind::MarkWantToRead,
        'book_id' => $book->id,
        'title' => $book->title,
    ]);

    $this->post(route('assistant.proposals.confirm'), ['ids' => [$proposal->id]])
        ->assertSessionHas('toast.kind', 'error')
        ->assertSessionHas('toast.title', 'Essa proposta não vale mais.');

    expect($book->refresh()->currentReading->status)->toBe(ReadingStatus::Reading);
});

test('confirming a rating shows the rating toast', function () {
    $book = ratedBook('Noites Brancas', 'Ana Souza', 3);
    $proposal = ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Avaliação'])->id,
        'kind' => ProposalKind::RateBook,
        'book_id' => $book->id,
        'title' => $book->title,
        'payload' => ['rating' => 5],
    ]);

    $this->post(route('assistant.proposals.confirm'), ['ids' => [$proposal->id]])
        ->assertSessionHas('toast.title', 'Nota salva.');

    expect($book->currentReading->refresh()->rating)->toBe(5);
});

test('confirming a status change shows the status toast', function () {
    $book = Book::factory()->create(['title' => 'Categorias']);
    $book->readings()->create(['status' => ReadingStatus::Reading, 'started_at' => now()]);
    $proposal = ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Status'])->id,
        'kind' => ProposalKind::ChangeStatus,
        'book_id' => $book->id,
        'title' => $book->title,
        'payload' => ['status' => ReadingStatus::Abandoned->value],
    ]);

    $this->post(route('assistant.proposals.confirm'), ['ids' => [$proposal->id]])
        ->assertSessionHas('toast.title', 'Status atualizado.');

    expect($book->currentReading->refresh()->status)->toBe(ReadingStatus::Abandoned);
});

test('confirming a saved suggestion adds it to the suggestions and shows the suggestions toast', function () {
    $proposal = ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Sugestões'])->id,
        'kind' => ProposalKind::SaveSuggestion,
        'title' => 'Torto Arado',
        'candidate' => ['title' => 'Torto Arado', 'authors' => ['Itamar Vieira Junior'], 'year' => 2019, 'pages' => 280, 'isbn13' => null],
    ]);

    $this->post(route('assistant.proposals.confirm'), ['ids' => [$proposal->id]])
        ->assertSessionHas('toast.title', 'Salvo nas sugestões.');

    expect(Recommendation::count())->toBe(1)
        ->and($proposal->refresh()->status)->toBe(ProposalStatus::Confirmed);
});

test('confirming a note shows the note toast', function () {
    $book = Book::factory()->create(['title' => 'Categorias']);
    $proposal = ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Nota'])->id,
        'kind' => ProposalKind::AddNote,
        'book_id' => $book->id,
        'title' => $book->title,
        'payload' => ['body' => 'Um trecho.', 'note_kind' => 'excerpt', 'page' => null],
    ]);

    $this->post(route('assistant.proposals.confirm'), ['ids' => [$proposal->id]])
        ->assertSessionHas('toast.title', 'Nota adicionada.');

    expect(Note::sole()->body_md)->toBe('Um trecho.');
});

test('confirming a goal shows the goal toast', function () {
    $proposal = ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Meta'])->id,
        'kind' => ProposalKind::SetGoal,
        'title' => '',
        'payload' => ['yearly' => 12],
    ]);

    $this->post(route('assistant.proposals.confirm'), ['ids' => [$proposal->id]])
        ->assertSessionHas('toast.title', 'Meta atualizada.');

    expect(app(GoalService::class)->yearly())->toBe(12);
});

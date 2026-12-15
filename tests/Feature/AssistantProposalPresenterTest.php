<?php

use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Http\Presenters\ChatPresenter;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatEntry;
use App\Models\ChatProposal;
use App\Models\QueueItem;
use App\Services\Ai\Chat\ChatModel;
use App\Services\Ai\Chat\ChatRole;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ScriptedChatModel;

beforeEach(function () {
    Carbon::setTestNow('2026-12-14 10:00:00');
    $this->withoutVite();
    app()->instance(ChatModel::class, new ScriptedChatModel([]));
});

afterEach(fn () => Carbon::setTestNow());

function proposalFor(ChatConversation $conversation, ?int $afterEntryId, ProposalKind $kind = ProposalKind::AddToQueue, string $title = 'Noites Brancas'): ChatProposal
{
    return ChatProposal::create([
        'chat_conversation_id' => $conversation->id,
        'after_entry_id' => $afterEntryId,
        'kind' => $kind,
        'title' => $title,
    ]);
}

function answerTurn(ChatConversation $conversation, string $question, string $answer): void
{
    $conversation->entries()->create(['role' => ChatRole::User, 'content' => $question]);
    $conversation->entries()->create(['role' => ChatRole::Tool, 'content' => '{}', 'tool_name' => 'propose_action']);
    $conversation->entries()->create(['role' => ChatRole::Assistant, 'content' => $answer]);
}

test('a proposal shows on the answer of the turn that made it, and a confirmed one on the next turn', function () {
    $conversation = ChatConversation::create(['title' => 'Fila']);
    answerTurn($conversation, 'Coloca Noites Brancas na fila', 'Pronto, aguardando.');
    proposalFor($conversation, null, title: 'Noites Brancas');
    $lastEntry = $conversation->entries()->get()->last();

    answerTurn($conversation, 'Marca Categorias como quero ler', 'Feito.');
    $second = ChatProposal::create([
        'chat_conversation_id' => $conversation->id,
        'after_entry_id' => $lastEntry->id,
        'kind' => ProposalKind::MarkWantToRead,
        'title' => 'Categorias',
        'status' => ProposalStatus::Confirmed,
        'result' => [],
    ]);

    $this->get(route('assistant.show', $conversation))
        ->assertInertia(fn (Assert $page) => $page
            ->has('messages', 4)
            ->where('messages.1.proposals.0.title', 'Noites Brancas')
            ->where('messages.1.proposals.0.status', 'pending')
            ->where('messages.1.proposals.0.label', 'Adicionar à fila')
            ->where('messages.1.proposals.0.detail', 'posição 1')
            ->where('messages.3.proposals.0.id', $second->id)
            ->where('messages.3.proposals.0.status', 'confirmed')
            ->where('messages.3.proposals.0.label', 'Marcar como quero ler')
            ->where('messages.3.proposals.0.detail', null));
});

test('a confirmed queue proposal shows the position it took', function () {
    $conversation = ChatConversation::create(['title' => 'Fila']);
    answerTurn($conversation, 'Coloca na fila', 'Pronto.');
    $proposal = proposalFor($conversation, null);
    $proposal->forceFill(['status' => ProposalStatus::Confirmed, 'result' => ['position' => 13]])->save();

    $this->get(route('assistant.show', $conversation))
        ->assertInertia(fn (Assert $page) => $page
            ->where('messages.1.proposals.0.detail', 'posição 13'));
});

test('a proposal with no final answer after it is not shown', function () {
    $conversation = ChatConversation::create(['title' => 'Fila']);
    answerTurn($conversation, 'Coloca na fila', 'Pronto.');
    proposalFor($conversation, ChatEntry::query()->max('id'));
    $conversation->entries()->create(['role' => ChatRole::User, 'content' => 'E agora?']);

    $this->get(route('assistant.show', $conversation))
        ->assertInertia(fn (Assert $page) => $page
            ->has('messages', 3)
            ->has('messages.1.proposals', 0));
});

test('a pending queue proposal says the position it would take after the queue', function () {
    $book = Book::factory()->create(['title' => 'Já na fila']);
    QueueItem::create(['book_id' => $book->id, 'position' => 4, 'added_at' => now()]);
    $conversation = ChatConversation::create(['title' => 'Fila']);
    answerTurn($conversation, 'Coloca na fila', 'Pronto.');
    proposalFor($conversation, null);

    $messages = ChatPresenter::messages($conversation->entries, $conversation->proposals);

    expect($messages[1]['proposals'][0]['detail'])->toBe('posição 5');
});

test('the conversation page reads its proposals in one query however many there are', function () {
    $conversation = ChatConversation::create(['title' => 'Fila']);
    answerTurn($conversation, 'Coloca na fila', 'Pronto.');
    foreach (range(1, 5) as $index) {
        proposalFor($conversation, null, title: "Livro {$index}");
    }

    $proposalQueries = 0;
    DB::listen(function ($query) use (&$proposalQueries) {
        if (str_contains($query->sql, 'chat_proposals')) {
            $proposalQueries++;
        }
    });

    $this->get(route('assistant.show', $conversation))->assertOk();

    expect($proposalQueries)->toBe(1);
});

test('a saved suggestion proposal is labelled as such, and its confirmed row has no detail', function () {
    $conversation = ChatConversation::create(['title' => 'Sugestões']);
    answerTurn($conversation, 'Salva Torto Arado', 'Posso salvar.');
    ChatProposal::create([
        'chat_conversation_id' => $conversation->id,
        'kind' => ProposalKind::SaveSuggestion,
        'title' => 'Torto Arado',
        'status' => ProposalStatus::Confirmed,
        'result' => ['recommendation_id' => 1],
    ]);

    $this->get(route('assistant.show', $conversation))
        ->assertInertia(fn (Assert $page) => $page
            ->where('messages.1.proposals.0.kind', 'save_suggestion')
            ->where('messages.1.proposals.0.label', 'Salvar como sugestão')
            ->where('messages.1.proposals.0.status', 'confirmed')
            ->where('messages.1.proposals.0.detail', null));
});

<?php

use App\Http\Requests\InputLimits;
use App\Jobs\RunAssistantTurn;
use App\Models\ChatConversation;
use App\Models\ChatEntry;
use App\Services\Ai\Chat\AgentOutcome;
use App\Services\Ai\Chat\AssistantTurnTracker;
use App\Services\Ai\Chat\ChatModel;
use App\Services\Ai\Chat\ChatRole;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ScriptedChatModel;

beforeEach(function () {
    Carbon::setTestNow('2026-12-14 10:00:00');
    $this->withoutVite();
    Queue::fake();
    app()->instance(ChatModel::class, new ScriptedChatModel([]));
});

afterEach(fn () => Carbon::setTestNow());

function assistantConversation(string $title = 'Conversa'): ChatConversation
{
    return ChatConversation::create(['title' => $title]);
}

test('the assistant start page lists the recent conversations and the model', function () {
    assistantConversation('Primeira conversa');

    $this->get(route('assistant.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('assistant')
            ->missing('overview')
            ->has('conversations', 1)
            ->where('conversations.0.title', 'Primeira conversa')
            ->where('model', config('services.ollama.chat_model'))
            ->missing('modelAvailability')
            ->loadDeferredProps(fn (Assert $reloaded) => $reloaded->where('modelAvailability', 'ready')));
});

test('starting a conversation titles it from the message, starts its turn and opens it', function () {
    $this->post(route('assistant.store'), ['text' => 'Quanto li este ano?']);

    $conversation = ChatConversation::sole();
    $this->assertNotNull($conversation);

    expect($conversation->title)->toBe('Quanto li este ano?')
        ->and(app(AssistantTurnTracker::class)->state($conversation))->toMatchArray([
            'status' => 'running',
            'text' => 'Quanto li este ano?',
        ]);

    Queue::assertPushed(RunAssistantTurn::class, fn (RunAssistantTurn $job) => $job->conversationId === $conversation->id
        && $job->text === 'Quanto li este ano?');

});

test('an empty message is rejected with the pt-BR message', function () {
    $this->post(route('assistant.store'), ['text' => '   '])
        ->assertSessionHasErrors(['text' => 'Escreva uma mensagem.']);

    expect(ChatConversation::count())->toBe(0);
    Queue::assertNothingPushed();
});

test('a message longer than the chat limit is rejected with the pt-BR message', function () {
    $this->post(route('assistant.store'), ['text' => str_repeat('a', InputLimits::CHAT_MESSAGE + 1)])
        ->assertSessionHasErrors(['text' => 'A mensagem pode ter até '.InputLimits::CHAT_MESSAGE.' caracteres.']);

    Queue::assertNothingPushed();
});

test('an open conversation shows its answers with the tools behind them, and hides the tool messages', function () {
    $conversation = assistantConversation('Fila');
    $conversation->entries()->create(['role' => ChatRole::User, 'content' => 'O que tenho na fila?']);
    $conversation->entries()->create(['role' => ChatRole::Assistant, 'content' => '', 'tool_calls' => [['name' => 'get_queue', 'arguments' => []]]]);
    $conversation->entries()->create(['role' => ChatRole::Tool, 'content' => '{"count":2}', 'tool_name' => 'get_queue']);
    $conversation->entries()->create(['role' => ChatRole::Assistant, 'content' => 'Você tem 2 livros na fila.']);

    $this->get(route('assistant.show', $conversation))
        ->assertInertia(fn (Assert $page) => $page
            ->component('assistant-conversation')
            ->where('conversation.id', $conversation->id)
            ->where('conversation.title', 'Fila')
            ->has('messages', 2)
            ->where('messages.0.role', 'user')
            ->where('messages.0.text', 'O que tenho na fila?')
            ->where('messages.1.role', 'assistant')
            ->where('messages.1.text', 'Você tem 2 livros na fila.')
            ->where('messages.1.tools', ['Consultou a fila'])
            ->where('turn.status', 'idle')
            ->missing('modelAvailability'));
});

test('an open conversation exposes the turn that is running, with the running labels', function () {
    $conversation = assistantConversation('Fila');
    $tracker = app(AssistantTurnTracker::class);
    $tracker->start($conversation, 'Qual a fila?');
    $tracker->toolStarted($conversation, 'get_queue');

    $this->get(route('assistant.show', $conversation))
        ->assertInertia(fn (Assert $page) => $page
            ->where('turn.status', 'running')
            ->where('turn.text', 'Qual a fila?')
            ->where('turn.steps', ['Consultando a fila']));
});

test('a follow-up message dispatches its turn', function () {
    $conversation = assistantConversation();

    $this->post(route('assistant.messages.store', $conversation), ['text' => 'E o próximo?'])
        ->assertRedirect(route('assistant.show', $conversation));

    Queue::assertPushed(RunAssistantTurn::class, fn (RunAssistantTurn $job) => $job->conversationId === $conversation->id
        && $job->text === 'E o próximo?');
    expect(app(AssistantTurnTracker::class)->isRunning($conversation))->toBeTrue();
});

test('a follow-up message is refused while the previous answer is still running', function () {
    $conversation = assistantConversation();
    app(AssistantTurnTracker::class)->start($conversation, 'Primeira');

    $this->post(route('assistant.messages.store', $conversation), ['text' => 'Segunda'])
        ->assertSessionHasErrors(['text' => 'Aguarde a resposta anterior.']);

    Queue::assertNothingPushed();
});

test('the turn endpoint reports idle, running and done states with running labels', function () {
    $conversation = assistantConversation();
    $tracker = app(AssistantTurnTracker::class);

    $this->getJson(route('assistant.turn', $conversation))
        ->assertOk()
        ->assertJson(['status' => 'idle', 'steps' => []]);

    $tracker->start($conversation, 'Oi');
    $tracker->toolStarted($conversation, 'search_library');

    $this->getJson(route('assistant.turn', $conversation))
        ->assertJson(['status' => 'running', 'steps' => ['Consultando a biblioteca']]);

    $tracker->finish($conversation, AgentOutcome::Answered);

    $this->getJson(route('assistant.turn', $conversation))
        ->assertJson(['status' => 'done', 'outcome' => 'answered']);
});

test('deleting a conversation removes its entries and its turn', function () {
    $conversation = assistantConversation();
    $conversation->entries()->create(['role' => ChatRole::User, 'content' => 'Oi']);
    app(AssistantTurnTracker::class)->start($conversation, 'Oi');

    $this->delete(route('assistant.destroy', $conversation))
        ->assertRedirect(route('assistant.index'));

    expect(ChatConversation::count())->toBe(0)
        ->and(ChatEntry::count())->toBe(0)
        ->and(app(AssistantTurnTracker::class)->state($conversation)['status'])->toBe('idle');
});

test('an unknown conversation answers not found', function () {
    $this->get('/assistant/999')->assertNotFound();
    $this->getJson('/assistant/999/turn')->assertNotFound();
    $this->post('/assistant/999/messages', ['text' => 'Oi'])->assertNotFound();
});

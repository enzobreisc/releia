<?php

use App\Http\Requests\InputLimits;
use App\Jobs\RunAssistantTurn;
use App\Models\Book;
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

test('a conversation started with a book is tied to it', function () {
    $book = Book::factory()->create(['title' => 'Duna']);

    $this->post(route('assistant.store'), ['text' => 'Quanto falta?', 'book_id' => $book->id]);

    expect(ChatConversation::sole()->book_id)->toBe($book->id);
});

test('a conversation started without a book is tied to none', function () {
    $this->post(route('assistant.store'), ['text' => 'Quanto falta?']);

    expect(ChatConversation::sole()->book_id)->toBeNull();
});

test('a conversation cannot be tied to a book that does not exist', function () {
    $this->post(route('assistant.store'), ['text' => 'Quanto falta?', 'book_id' => 999])
        ->assertSessionHasErrors('book_id');

    expect(ChatConversation::count())->toBe(0);
});

test('the start page about a book offers it as the context', function () {
    $book = Book::factory()->withAuthors(['Frank Herbert'])->create(['title' => 'Duna']);

    $this->get(route('assistant.index', ['book' => $book->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('book', ['id' => $book->id, 'title' => 'Duna', 'authors' => 'Frank Herbert']));
});

test('the start page has no book context by default or for an unknown book', function () {
    $this->get(route('assistant.index'))->assertInertia(fn (Assert $page) => $page->where('book', null));
    $this->get(route('assistant.index', ['book' => 999]))->assertInertia(fn (Assert $page) => $page->where('book', null));
});

test('an open conversation shows the book it is about and another conversation shows none', function () {
    $book = Book::factory()->create(['title' => 'Duna']);
    $about = ChatConversation::create(['title' => 'Sobre Duna', 'book_id' => $book->id]);
    $other = assistantConversation('Outra');

    $this->get(route('assistant.show', $about))
        ->assertInertia(fn (Assert $page) => $page->where('conversation.book.id', $book->id)->where('conversation.book.title', 'Duna'));
    $this->get(route('assistant.show', $other))
        ->assertInertia(fn (Assert $page) => $page->where('conversation.book', null));
});

test('removing the book context clears only that conversation', function () {
    $book = Book::factory()->create();
    $about = ChatConversation::create(['title' => 'Sobre', 'book_id' => $book->id]);
    $sibling = ChatConversation::create(['title' => 'Irmã', 'book_id' => $book->id]);

    $this->delete(route('assistant.book.destroy', $about))->assertRedirect(route('assistant.show', $about));

    expect($about->fresh()->book_id)->toBeNull()
        ->and($sibling->fresh()->book_id)->toBe($book->id);
});

test('deleting a book clears the link of its conversations and keeps them', function () {
    $book = Book::factory()->create();
    $conversation = ChatConversation::create(['title' => 'Sobre', 'book_id' => $book->id]);

    $book->delete();

    expect($conversation->fresh())->not->toBeNull()
        ->and($conversation->fresh()->book_id)->toBeNull();
});

test('the continue message after a timed out turn goes through the same send flow', function () {
    $conversation = assistantConversation('Fila');
    $tracker = app(AssistantTurnTracker::class);
    $tracker->start($conversation, 'O que tem na fila?');
    $tracker->finish($conversation, AgentOutcome::TimedOut);
    $message = __('Continue de onde parou, com o que você já consultou.');

    $this->post(route('assistant.messages.store', $conversation), ['text' => $message])
        ->assertRedirect(route('assistant.show', $conversation));

    expect($tracker->state($conversation))->toMatchArray(['status' => 'running', 'text' => $message]);
    Queue::assertPushed(RunAssistantTurn::class, fn (RunAssistantTurn $job) => $job->text === $message);
});

test('the continue message is sent in English when the app is in English', function () {
    app()->setLocale('en');

    expect(__('Continue de onde parou, com o que você já consultou.'))
        ->toBe('Continue where you left off, with what you already looked up.');
});

<?php

use App\Models\Book;
use App\Models\ChatEntry;
use App\Models\QueueItem;
use App\Services\Ai\Chat\AgentOutcome;
use App\Services\Ai\Chat\AssistantChat;
use App\Services\Ai\Chat\ChatAgent;
use App\Services\Ai\Chat\ChatMessage;
use App\Services\Ai\Chat\ChatModel;
use App\Services\Ai\Chat\ChatModelAvailability;
use App\Services\Ai\Chat\ChatModelTimedOut;
use App\Services\Ai\Chat\ChatModelUnavailable;
use App\Services\Ai\Chat\ChatReply;
use App\Services\Ai\Chat\ChatRole;
use App\Services\Ai\Chat\ConversationWindow;
use App\Services\Ai\Chat\ToolCall;
use App\Services\Ai\Chat\Tools\ToolRegistry;
use App\Services\ChatConversationService;
use Illuminate\Support\Carbon;
use Tests\Support\ScriptedChatModel;

beforeEach(fn () => Carbon::setTestNow('2026-12-14 10:00:00'));

afterEach(fn () => Carbon::setTestNow());

function assistantWith(ChatModel $model): AssistantChat
{
    $agent = new ChatAgent($model, app(ToolRegistry::class), new ConversationWindow);

    return new AssistantChat($agent, app(ChatConversationService::class));
}

function queuedBookTitled(string $title): void
{
    $book = Book::factory()->withAuthors(['Autor da conversa'])->create(['title' => $title, 'pages' => 200]);

    QueueItem::create(['book_id' => $book->id, 'position' => 1, 'added_at' => Carbon::now()]);
}

test('a first message stores the user message and the produced messages and returns the result', function () {
    queuedBookTitled('Dom Casmurro');
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('get_queue')]),
        new ChatReply('Você tem 1 livro na fila.'),
    ]);
    $conversation = app(ChatConversationService::class)->start('O que tem na fila?');

    $result = assistantWith($model)->send($conversation, 'O que tem na fila?');

    $entries = ChatEntry::query()->where('chat_conversation_id', $conversation->id)->orderBy('id')->get();
    expect($result->outcome)->toBe(AgentOutcome::Answered)
        ->and($result->answer)->toBe('Você tem 1 livro na fila.')
        ->and($entries->pluck('role')->all())->toBe([
            ChatRole::User,
            ChatRole::Assistant,
            ChatRole::Tool,
            ChatRole::Assistant,
        ])
        ->and($entries->first()->content)->toBe('O que tem na fila?')
        ->and($entries->last()->content)->toBe('Você tem 1 livro na fila.');
});

test('a second message sends the earlier turn to the model and stores only the new turn once', function () {
    queuedBookTitled('Dom Casmurro');
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('get_queue')]),
        new ChatReply('Você tem 1 livro na fila.'),
        new ChatReply('Dom Casmurro é o mais curto.'),
    ]);
    $assistant = assistantWith($model);
    $conversation = app(ChatConversationService::class)->start('O que tem na fila?');
    $assistant->send($conversation, 'O que tem na fila?');
    $storedBefore = ChatEntry::query()->count();

    $assistant->send($conversation, 'E desses, qual é o mais curto?');

    $sentToModel = $model->receivedMessages[2];
    expect(array_map(fn (ChatMessage $message) => $message->content, $sentToModel))
        ->toContain('O que tem na fila?')
        ->and(array_filter($sentToModel, fn (ChatMessage $message) => $message->role === ChatRole::Tool))->toHaveCount(1)
        ->and(ChatEntry::query()->count() - $storedBefore)->toBe(2)
        ->and(ChatEntry::query()->where('content', 'E desses, qual é o mais curto?')->count())->toBe(1);
});

test('a model that is unavailable stores the user message and no assistant message', function () {
    $model = new ScriptedChatModel([new ChatModelUnavailable(ChatModelAvailability::ServerUnreachable)]);
    $conversation = app(ChatConversationService::class)->start('Quanto tempo falta?');

    $result = assistantWith($model)->send($conversation, 'Quanto tempo falta?');

    $entries = ChatEntry::query()->where('chat_conversation_id', $conversation->id)->get();
    expect($result->outcome)->toBe(AgentOutcome::ModelUnavailable)
        ->and($entries->pluck('role')->all())->toBe([ChatRole::User]);
});

test('the user message is stored before the model is asked, so a proposal made in the turn can follow it', function () {
    $conversation = app(ChatConversationService::class)->start('Oi');
    $storedWhenAsked = [];
    $model = new class(function () use (&$storedWhenAsked, $conversation): void {
        $storedWhenAsked[] = ChatEntry::query()->where('chat_conversation_id', $conversation->id)->count();
    }) implements ChatModel
    {
        public function __construct(private readonly Closure $onReply) {}

        public function reply(array $messages, array $tools = [], ?Closure $onText = null): ChatReply
        {
            ($this->onReply)();

            return new ChatReply('Claro.');
        }

        public function availability(): ChatModelAvailability
        {
            return ChatModelAvailability::Ready;
        }
    };

    assistantWith($model)->send($conversation, 'Oi');

    expect($storedWhenAsked)->toBe([1]);
});

test('sending a message moves the conversation updated_at forward', function () {
    $model = new ScriptedChatModel([new ChatReply('Claro.')]);
    $conversation = app(ChatConversationService::class)->start('Oi');
    $startedAt = $conversation->updated_at;
    Carbon::setTestNow('2026-12-14 10:05:00');

    assistantWith($model)->send($conversation, 'Oi');

    expect($conversation->refresh()->updated_at->greaterThan($startedAt))->toBeTrue();
});

test('a conversation about a book tells the model which book is open', function () {
    $book = Book::factory()->withAuthors(['Frank Herbert'])->create(['title' => 'Duna']);
    $model = new ScriptedChatModel([new ChatReply('Tem 688 páginas.')]);
    $conversation = app(ChatConversationService::class)->start('Quantas páginas tem?', $book);

    assistantWith($model)->send($conversation, 'Quantas páginas tem?');

    expect($model->receivedMessages[0][0]->content)->toContain('livro "Duna" de Frank Herbert (id '.$book->id.') aberto no app');
});

test('a conversation without a book does not mention an open book', function () {
    Book::factory()->create(['title' => 'Duna']);
    $model = new ScriptedChatModel([new ChatReply('Oi.')]);
    $conversation = app(ChatConversationService::class)->start('Oi');

    assistantWith($model)->send($conversation, 'Oi');

    expect($model->receivedMessages[0][0]->content)->not->toContain('aberto no app');
});

test('a conversation about a book keeps telling the model about it in every round', function () {
    $book = Book::factory()->create(['title' => 'Duna']);
    queuedBookTitled('Dom Casmurro');
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('get_queue')]),
        new ChatReply('Tem um livro na fila.'),
    ]);
    $conversation = app(ChatConversationService::class)->start('E a fila?', $book);

    assistantWith($model)->send($conversation, 'E a fila?');

    expect($model->receivedMessages)->toHaveCount(2)
        ->and($model->receivedMessages[1][0]->content)->toContain('aberto no app');
});

test('continuing after a timed out turn keeps what the model already looked up', function () {
    queuedBookTitled('Dom Casmurro');
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('get_queue')]),
        new ChatModelTimedOut,
        new ChatReply('Você tem 1 livro na fila.'),
    ]);
    $conversation = app(ChatConversationService::class)->start('O que tem na fila?');
    $chat = assistantWith($model);

    $timedOut = $chat->send($conversation, 'O que tem na fila?');
    $continued = $chat->send($conversation, 'Continue de onde parou, com o que você já consultou.');

    $received = $model->receivedMessages[2];
    expect($timedOut->outcome)->toBe(AgentOutcome::TimedOut)
        ->and($continued->outcome)->toBe(AgentOutcome::Answered)
        ->and(array_map(fn (ChatMessage $message) => $message->role, array_slice($received, 1)))
        ->toBe([ChatRole::User, ChatRole::Assistant, ChatRole::Tool, ChatRole::User]);
});

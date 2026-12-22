<?php

use App\Models\Book;
use App\Models\QueueItem;
use App\Services\Ai\Chat\AgentOutcome;
use App\Services\Ai\Chat\AgentResult;
use App\Services\Ai\Chat\ChatAgent;
use App\Services\Ai\Chat\ChatMessage;
use App\Services\Ai\Chat\ChatModel;
use App\Services\Ai\Chat\ChatModelAvailability;
use App\Services\Ai\Chat\ChatModelRequestFailed;
use App\Services\Ai\Chat\ChatModelTimedOut;
use App\Services\Ai\Chat\ChatModelUnavailable;
use App\Services\Ai\Chat\ChatReply;
use App\Services\Ai\Chat\ChatRole;
use App\Services\Ai\Chat\ConversationWindow;
use App\Services\Ai\Chat\ToolCall;
use App\Services\Ai\Chat\ToolDefinition;
use App\Services\Ai\Chat\Tools\ToolRegistry;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Exceptions;
use Tests\Support\CountingChatTool;
use Tests\Support\FailingChatTool;
use Tests\Support\LargeResultChatTool;
use Tests\Support\RecordingAgentProgress;
use Tests\Support\ScriptedChatModel;

beforeEach(fn () => Carbon::setTestNow('2026-12-14 10:00:00'));

afterEach(fn () => Carbon::setTestNow());

function chatAgentWith(ScriptedChatModel $model, ?ToolRegistry $tools = null, int $maxSeconds = 90): ChatAgent
{
    return new ChatAgent($model, $tools ?? app(ToolRegistry::class), new ConversationWindow, $maxSeconds);
}

function agentQueueBook(string $title, int $position): void
{
    $book = Book::factory()->withAuthors(['Autor da fila'])->create(['title' => $title, 'pages' => 200]);

    QueueItem::create(['book_id' => $book->id, 'position' => $position, 'added_at' => Carbon::now()]);
}

/** @return array{CountingChatTool, ToolRegistry} */
function countingRegistry(): array
{
    $tool = new CountingChatTool;

    return [$tool, new ToolRegistry([$tool])];
}

test('a plain text answer ends the turn without tools', function () {
    $model = new ScriptedChatModel([new ChatReply('Você tem 3 livros.')]);

    $result = chatAgentWith($model)->reply([ChatMessage::user('Quantos livros?')]);

    expect($result)->toEqual(new AgentResult(
        AgentOutcome::Answered,
        'Você tem 3 livros.',
        [ChatMessage::assistant('Você tem 3 livros.')],
        [],
    ))->and($model->callCount())->toBe(1);
});

test('a tool round feeds the query result back to the model before the answer', function () {
    agentQueueBook('Dom Casmurro', 1);
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('get_queue')]),
        new ChatReply('Você tem 1 livro na fila.'),
    ]);

    $result = chatAgentWith($model)->reply([ChatMessage::user('O que tem na fila?')]);

    $toolMessage = Arr::last($model->receivedMessages[1]);
    expect($toolMessage->role)->toBe(ChatRole::Tool)
        ->and($toolMessage->toolName)->toBe('get_queue')
        ->and(json_decode($toolMessage->content, true)['count'])->toBe(1)
        ->and($result->outcome)->toBe(AgentOutcome::Answered)
        ->and($result->answer)->toBe('Você tem 1 livro na fila.')
        ->and($result->toolsUsed)->toBe(['get_queue']);
});

test('the first model call gets the system prompt with today and the user message', function () {
    $model = new ScriptedChatModel([new ChatReply('Oi')]);

    chatAgentWith($model)->reply([ChatMessage::user('Oi')]);

    expect($model->receivedMessages[0][0]->role)->toBe(ChatRole::System)
        ->and($model->receivedMessages[0][0]->content)->toContain('Hoje é 14/12/2026.')
        ->and($model->receivedMessages[0][1])->toEqual(ChatMessage::user('Oi'));
});

test('the agent offers every registered tool definition to the model', function () {
    $model = new ScriptedChatModel([new ChatReply('Oi')]);

    chatAgentWith($model)->reply([ChatMessage::user('Oi')]);

    $names = array_map(fn (ToolDefinition $definition): string => $definition->name, $model->receivedTools[0]);
    expect($names)->toEqualCanonicalizing([
        'search_library',
        'get_queue',
        'get_shopping_list',
        'reading_stats',
        'search_notes',
        'find_books',
        'lookup_price',
        'lookup_author',
        'propose_action',
        'taste_profile',
        'recommend_books',
        'compare_books',
        'reading_timeline',
        'library_gaps',
        'related_to',
        'web_search',
    ]);
});

test('progress reports each tool call of a round in order', function () {
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('get_queue'), new ToolCall('get_shopping_list')]),
        new ChatReply('Pronto.'),
    ]);
    $progress = new RecordingAgentProgress;

    chatAgentWith($model)->reply([ChatMessage::user('Mostra tudo')], $progress);

    expect($progress->toolNames)->toBe(['get_queue', 'get_shopping_list']);
});

test('a call repeated in a later round is not run again and the model answers without tools', function () {
    [$tool, $tools] = countingRegistry();
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('contar', ['termo' => 'a'])]),
        new ChatReply('', [new ToolCall('contar', ['termo' => 'a'])]),
        new ChatReply('Contei uma vez.'), ]);

    $result = chatAgentWith($model, $tools)->reply([ChatMessage::user('Conta')]);

    expect($result->answer)->toBe('Contei uma vez.')
        ->and($tool->runs)->toBe(1)
        ->and($model->receivedTools[2])->toBe([])
        ->and($result->newMessages)->toHaveCount(3);
});

test('five rounds of tool calls without a text answer end with no answer', function () {
    [$tool, $tools] = countingRegistry();
    $model = new ScriptedChatModel(array_map(
        fn (int $round): ChatReply => new ChatReply('', [new ToolCall('contar', ['rodada' => $round])]),
        range(1, 5),
    ));

    $result = chatAgentWith($model, $tools)->reply([ChatMessage::user('Conta')]);

    expect($result->outcome)->toBe(AgentOutcome::NoAnswer)
        ->and($model->callCount())->toBe(5)
        ->and($tool->runs)->toBe(5)
        ->and($result->newMessages)->toHaveCount(10);
});

test('the fifth round offers no tools, so the model answers with what it found', function () {
    [$tool, $tools] = countingRegistry();
    $model = new ScriptedChatModel([
        ...array_map(
            fn (int $round): ChatReply => new ChatReply('', [new ToolCall('contar', ['rodada' => $round])]),
            range(1, 4),
        ),
        new ChatReply('Encontrei quatro.'),
    ]);

    $result = chatAgentWith($model, $tools)->reply([ChatMessage::user('Conta')]);

    expect($result->answer)->toBe('Encontrei quatro.')
        ->and($model->receivedTools[3])->not->toBe([])
        ->and($model->receivedTools[4])->toBe([])
        ->and($tool->runs)->toBe(4);
});

test('an empty answer gives no answer', function () {
    $model = new ScriptedChatModel([new ChatReply('   ')]);

    $result = chatAgentWith($model)->reply([ChatMessage::user('Oi')]);

    expect($result->outcome)->toBe(AgentOutcome::NoAnswer)
        ->and($result->newMessages)->toBe([]);
});

test('an unavailable model gives model unavailable with its availability', function () {
    $model = new ScriptedChatModel([new ChatModelUnavailable(ChatModelAvailability::ModelMissing)]);

    $result = chatAgentWith($model)->reply([ChatMessage::user('Oi')]);

    expect($result->outcome)->toBe(AgentOutcome::ModelUnavailable)
        ->and($result->availability)->toBe(ChatModelAvailability::ModelMissing);
});

test('a model that times out gives timed out', function () {
    $model = new ScriptedChatModel([new ChatModelTimedOut('O modelo demorou.')]);

    expect(chatAgentWith($model)->reply([ChatMessage::user('Oi')])->outcome)->toBe(AgentOutcome::TimedOut);
});

test('the text of the answer is passed to the progress as it is written', function () {
    $progress = new RecordingAgentProgress;

    chatAgentWith(new ScriptedChatModel([new ChatReply('Você tem 3 livros.')]))->reply([ChatMessage::user('Quantos?')], $progress);

    expect($progress->streamedTexts)->toBe(['Você tem 3 livros.']);
});

test('a request the model fails is its own outcome and is reported', function () {
    Exceptions::fake();
    $model = new ScriptedChatModel([new ChatModelRequestFailed(400, 'exceeds the context size')]);

    $result = chatAgentWith($model)->reply([ChatMessage::user('Oi')]);

    expect($result->outcome)->toBe(AgentOutcome::RequestFailed)
        ->and($result->availability)->toBeNull();
    Exceptions::assertReported(ChatModelRequestFailed::class);
});

test('a turn with no time left gives timed out without calling the model', function () {
    $model = new ScriptedChatModel([new ChatReply('Oi')]);

    $result = chatAgentWith($model, maxSeconds: 0)->reply([ChatMessage::user('Oi')]);

    expect($result->outcome)->toBe(AgentOutcome::TimedOut)
        ->and($model->callCount())->toBe(0);
});

test('a model that fails after a tool round keeps the messages produced before the failure', function () {
    agentQueueBook('Dom Casmurro', 1);
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('get_queue')]),
        new ChatModelUnavailable(ChatModelAvailability::ServerUnreachable),
    ]);

    $result = chatAgentWith($model)->reply([ChatMessage::user('O que tem na fila?')]);

    expect($result->outcome)->toBe(AgentOutcome::ModelUnavailable)
        ->and($result->availability)->toBe(ChatModelAvailability::ServerUnreachable)
        ->and($result->newMessages)->toHaveCount(2)
        ->and($result->newMessages[0]->toolCalls)->toEqual([new ToolCall('get_queue')])
        ->and($result->newMessages[1]->role)->toBe(ChatRole::Tool)
        ->and($result->toolsUsed)->toBe(['get_queue']);
});

test('a tool that throws returns an error to the model, which is asked again', function () {
    Exceptions::fake();
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('quebra')]),
        new ChatReply('Não consegui consultar isso.'),
    ]);

    $result = chatAgentWith($model, new ToolRegistry([new FailingChatTool]))->reply([ChatMessage::user('Oi')]);

    expect($result->outcome)->toBe(AgentOutcome::Answered)
        ->and(Arr::last($model->receivedMessages[1])->content)->toBe('{"error":"Não foi possível consultar isso. Nada foi alterado."}');
});

test('a tool result too big for the context is shortened only for the next model call', function () {
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('texto_grande')]),
        new ChatReply('Pronto.'),
    ]);

    $result = chatAgentWith($model, new ToolRegistry([new LargeResultChatTool]))->reply([ChatMessage::user('Mostra')]);

    expect(Arr::last($model->receivedMessages[1])->content)->toEndWith('… [resultado cortado]')
        ->and(mb_strlen(Arr::last($model->receivedMessages[1])->content))->toBeLessThan(2000)
        ->and($result->newMessages)->toHaveCount(3)
        ->and($result->newMessages[1]->content)->toContain(str_repeat('a', 12000));
});

test('an older turn is dropped from the model call when the produced messages exceed the budget', function () {
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('texto_grande', ['tamanho' => 7000])]),
        new ChatReply('Pronto.'),
    ]);
    $history = [
        ChatMessage::user('Pergunta antiga'),
        ChatMessage::assistant(str_repeat('b', 3000)),
        ChatMessage::user('Nova pergunta'),
    ];

    chatAgentWith($model, new ToolRegistry([new LargeResultChatTool]))->reply($history);

    $sent = $model->receivedMessages[1];
    expect(array_column($sent, 'content'))->not->toContain('Pergunta antiga')
        ->and($sent[1])->toEqual(ChatMessage::user('Nova pergunta'))
        ->and(Arr::last($sent)->content)->not->toEndWith('… [resultado cortado]');
});

test('without two-pass the answer after tool results is the only call and keeps the tools', function () {
    agentQueueBook('Dom Casmurro', 1);
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('get_queue')]),
        new ChatReply('Você tem 1 livro na fila.'),
    ]);

    $result = chatAgentWith($model)->reply([ChatMessage::user('O que tem na fila?')]);

    expect($model->callCount())->toBe(2)
        ->and($model->receivedTools[1])->not->toBeEmpty()
        ->and($result->answer)->toBe('Você tem 1 livro na fila.');
});

test('with two-pass the answer after tool results is written by a call without tools', function () {
    agentQueueBook('Dom Casmurro', 1);
    config()->set('services.ollama.two_pass', true);
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('get_queue')]),
        new ChatReply('Rascunho descartado.'),
        new ChatReply('Você tem 1 livro na fila.'),
    ]);

    $result = chatAgentWith($model)->reply([ChatMessage::user('O que tem na fila?')]);

    expect($model->callCount())->toBe(3)
        ->and($model->receivedTools[2])->toBe([])
        ->and(Arr::last($model->receivedMessages[2])->role)->toBe(ChatRole::Tool)
        ->and($result->outcome)->toBe(AgentOutcome::Answered)
        ->and($result->answer)->toBe('Você tem 1 livro na fila.')
        ->and($result->newMessages)->toHaveCount(3)
        ->and(Arr::last($result->newMessages))->toEqual(ChatMessage::assistant('Você tem 1 livro na fila.'))
        ->and($result->toolsUsed)->toBe(['get_queue']);
});

test('with two-pass a plain chat answer makes no extra call', function () {
    config()->set('services.ollama.two_pass', true);
    $model = new ScriptedChatModel([new ChatReply('Oi, tudo bem?')]);

    $result = chatAgentWith($model)->reply([ChatMessage::user('Oi')]);

    expect($model->callCount())->toBe(1)
        ->and($result->answer)->toBe('Oi, tudo bem?');
});

test('with two-pass an empty final answer falls back to the draft', function () {
    agentQueueBook('Dom Casmurro', 1);
    config()->set('services.ollama.two_pass', true);
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('get_queue')]),
        new ChatReply('Você tem 1 livro na fila.'),
        new ChatReply('  '),
    ]);

    $result = chatAgentWith($model)->reply([ChatMessage::user('O que tem na fila?')]);

    expect($model->callCount())->toBe(3)
        ->and($result->outcome)->toBe(AgentOutcome::Answered)
        ->and($result->answer)->toBe('Você tem 1 livro na fila.');
});

test('with two-pass a final call that times out gives timed out and keeps the tool messages', function () {
    agentQueueBook('Dom Casmurro', 1);
    config()->set('services.ollama.two_pass', true);
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('get_queue')]),
        new ChatReply('Rascunho descartado.'),
        new ChatModelTimedOut('O modelo demorou.'),
    ]);

    $result = chatAgentWith($model)->reply([ChatMessage::user('O que tem na fila?')]);

    expect($result->outcome)->toBe(AgentOutcome::TimedOut)
        ->and($result->newMessages)->toHaveCount(2)
        ->and($result->toolsUsed)->toBe(['get_queue']);
});

test('the container builds the agent with the bound chat model', function () {
    app()->instance(ChatModel::class, new ScriptedChatModel([new ChatReply('Olá')]));

    expect(app(ChatAgent::class)->reply([ChatMessage::user('Oi')])->answer)->toBe('Olá');
});

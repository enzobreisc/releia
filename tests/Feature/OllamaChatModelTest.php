<?php

use App\Services\Ai\Chat\ChatMessage;
use App\Services\Ai\Chat\ChatModel;
use App\Services\Ai\Chat\ChatModelAvailability;
use App\Services\Ai\Chat\ChatModelLimits;
use App\Services\Ai\Chat\ChatModelRequestFailed;
use App\Services\Ai\Chat\ChatModelTimedOut;
use App\Services\Ai\Chat\ChatModelUnavailable;
use App\Services\Ai\Chat\ChatReply;
use App\Services\Ai\Chat\OllamaChatModel;
use App\Services\Ai\Chat\ToolCall;
use App\Services\Ai\Chat\ToolDefinition;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function ollamaReply(string $content, array $toolCalls = []): array
{
    return ['message' => ['role' => 'assistant', 'content' => $content, 'tool_calls' => $toolCalls]];
}

function chatModel(): ChatModel
{
    return app(ChatModel::class);
}

function unavailableAvailabilityOf(callable $reply): ?ChatModelAvailability
{
    try {
        $reply();
    } catch (ChatModelUnavailable $exception) {
        return $exception->availability;
    }

    return null;
}

test('the request is a single streaming chat without thinking and with the options', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaReply('Olá'))]);

    chatModel()->reply([ChatMessage::user('Oi')]);

    Http::assertSentCount(1);
    Http::assertSent(function (Request $request) {
        return str_ends_with($request->url(), '/api/chat')
            && $request['stream'] === true
            && $request['think'] === false
            && $request['keep_alive'] === '10m'
            && $request['options'] === ['temperature' => 0, 'num_ctx' => 16384, 'num_predict' => 1024];
    });
});

test('the request serialises the messages and the tools', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaReply('Olá'))]);
    $tool = new ToolDefinition('buscar', 'Busca livros', ['autor' => ['type' => 'string']], ['autor']);

    chatModel()->reply([ChatMessage::system('Regras'), ChatMessage::user('Oi')], [$tool]);

    Http::assertSent(function (Request $request) use ($tool) {
        return $request['messages'] === [
            ['role' => 'system', 'content' => 'Regras'],
            ['role' => 'user', 'content' => 'Oi'],
        ]
            && json_decode(json_encode($request['tools'], JSON_THROW_ON_ERROR), true) === json_decode(json_encode([$tool->toArray()], JSON_THROW_ON_ERROR), true);
    });
});

test('the request omits the tools and the format when there are no tools', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaReply('Olá'))]);

    chatModel()->reply([ChatMessage::user('Oi')]);

    Http::assertSent(function (Request $request) {
        $body = $request->data();

        return ! array_key_exists('tools', $body) && ! array_key_exists('format', $body);
    });
});

test('a plain answer becomes the trimmed content without calls', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaReply('  Olá, leitor.  '))]);

    $reply = chatModel()->reply([ChatMessage::user('Oi')]);

    expect($reply)->toEqual(new ChatReply('Olá, leitor.'))
        ->and($reply->hasToolCalls())->toBeFalse();
});

test('a tool call answer becomes a tool call with its name and array arguments', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaReply('', [
        ['function' => ['name' => 'buscar', 'arguments' => ['autor' => 'Clarice Lispector']]],
    ]))]);

    $reply = chatModel()->reply([ChatMessage::user('Mais da Clarice')]);

    expect($reply->toolCalls)->toEqual([new ToolCall('buscar', ['autor' => 'Clarice Lispector'])]);
});

test('arguments given as a JSON string are decoded', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaReply('', [
        ['function' => ['name' => 'buscar', 'arguments' => '{"autor":"Jane Austen"}']],
    ]))]);

    expect(chatModel()->reply([ChatMessage::user('Oi')])->toolCalls)
        ->toEqual([new ToolCall('buscar', ['autor' => 'Jane Austen'])]);
});

test('arguments given as a JSON list become empty arguments', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaReply('', [
        ['function' => ['name' => 'buscar', 'arguments' => '[1,2]']],
    ]))]);

    expect(chatModel()->reply([ChatMessage::user('Oi')])->toolCalls)->toEqual([new ToolCall('buscar')]);
});

test('arguments given as an array list become empty arguments', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaReply('', [
        ['function' => ['name' => 'buscar', 'arguments' => [1, 2]]],
    ]))]);

    expect(chatModel()->reply([ChatMessage::user('Oi')])->toolCalls)->toEqual([new ToolCall('buscar')]);
});

test('object-shaped arguments pass through unchanged', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaReply('', [
        ['function' => ['name' => 'buscar', 'arguments' => ['autor' => 'Jane Austen', 'limite' => 3]]],
    ]))]);

    expect(chatModel()->reply([ChatMessage::user('Oi')])->toolCalls)
        ->toEqual([new ToolCall('buscar', ['autor' => 'Jane Austen', 'limite' => 3])]);
});

test('arguments that are not valid JSON become empty arguments', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaReply('', [
        ['function' => ['name' => 'buscar', 'arguments' => '{não é json']],
    ]))]);

    expect(chatModel()->reply([ChatMessage::user('Oi')])->toolCalls)->toEqual([new ToolCall('buscar')]);
});

test('calls without a valid name are dropped', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaReply('', [
        ['function' => ['name' => '   ', 'arguments' => []]],
        ['function' => ['arguments' => []]],
        ['function' => ['name' => 42]],
        'buscar',
        ['function' => ['name' => 'ler', 'arguments' => []]],
    ]))]);

    expect(chatModel()->reply([ChatMessage::user('Oi')])->toolCalls)->toEqual([new ToolCall('ler')]);
});

test('more than eight calls are capped at eight', function () {
    $calls = array_map(
        fn (int $index): array => ['function' => ['name' => "buscar{$index}", 'arguments' => []]],
        range(1, 10),
    );
    Http::fake(['*/api/chat' => Http::response(ollamaReply('', $calls))]);

    $reply = chatModel()->reply([ChatMessage::user('Oi')]);

    expect($reply->toolCalls)->toHaveCount(8)
        ->and($reply->toolCalls[7]->name)->toBe('buscar8');
});

test('a content that is not a string becomes an empty content', function () {
    Http::fake(['*/api/chat' => Http::response(['message' => ['role' => 'assistant', 'content' => 42]])]);

    expect(chatModel()->reply([ChatMessage::user('Oi')]))->toEqual(new ChatReply(''));
});

test('a model that is not installed is reported as a missing model', function () {
    Http::fake(['*/api/chat' => Http::response(['error' => 'model not found'], 404)]);

    expect(unavailableAvailabilityOf(fn () => chatModel()->reply([ChatMessage::user('Oi')])))
        ->toBe(ChatModelAvailability::ModelMissing);
});

test('a server error is a failed request, not an unreachable server', function () {
    Http::fake(['*/api/chat' => Http::response(['error' => 'boom'], 500)]);

    expect(fn () => chatModel()->reply([ChatMessage::user('Oi')]))
        ->toThrow(ChatModelRequestFailed::class, 'HTTP 500): boom');
});

test('a server error is retried once with a higher temperature', function () {
    Http::fake(['*/api/chat' => Http::sequence()
        ->push(['error' => 'XML syntax error on line 3'], 500)
        ->push(ollamaReply('Olá'))]);

    $reply = chatModel()->reply([ChatMessage::user('Oi')]);

    expect($reply->content)->toBe('Olá');
    $temperatures = [];
    Http::assertSent(function (Request $request) use (&$temperatures) {
        $temperatures[] = $request['options']['temperature'];

        return true;
    });
    expect($temperatures)->toBe([0, 0.3]);
});

test('a server error is not retried when no time is left in the request limit', function () {
    Http::fake(['*/api/chat' => Http::response(['error' => 'XML syntax error'], 500)]);
    $model = new OllamaChatModel('http://localhost:11434', 'modelo', 0, new ChatModelLimits(16384, 1024));

    expect(fn () => $model->reply([ChatMessage::user('Oi')]))->toThrow(ChatModelRequestFailed::class);
    Http::assertSentCount(1);
});

test('a server error that persists after the retry is a failed request', function () {
    Http::fake(['*/api/chat' => Http::response(['error' => 'XML syntax error'], 500)]);

    expect(fn () => chatModel()->reply([ChatMessage::user('Oi')]))->toThrow(ChatModelRequestFailed::class);
    Http::assertSentCount(2);
});

test('a request Ollama refuses is a failed request', function () {
    Http::fake(['*/api/chat' => Http::response(['error' => 'request (4981 tokens) exceeds the available context size (4096 tokens)'], 400)]);

    expect(fn () => chatModel()->reply([ChatMessage::user('Oi')]))
        ->toThrow(ChatModelRequestFailed::class, 'HTTP 400): request (4981 tokens) exceeds the available context size');
});

test('a server that refuses the connection is reported as unreachable', function () {
    Http::fake(['*/api/chat' => Http::failedConnection('Failed to connect to localhost port 11434: Connection refused')]);

    expect(unavailableAvailabilityOf(fn () => chatModel()->reply([ChatMessage::user('Oi')])))
        ->toBe(ChatModelAvailability::ServerUnreachable);
});

test('a request that connects but times out throws a timed out error', function () {
    Http::fake(['*/api/chat' => Http::failedConnection('cURL error 28: Operation timed out after 60000 milliseconds')]);

    expect(fn () => chatModel()->reply([ChatMessage::user('Oi')]))->toThrow(ChatModelTimedOut::class);
});

test('availability is ready when the model answers', function () {
    Http::fake(['*/api/show' => Http::response(['modelfile' => ''])]);

    expect(chatModel()->availability())->toBe(ChatModelAvailability::Ready);
});

test('availability reports a model that was never pulled', function () {
    Http::fake(['*/api/show' => Http::response(['error' => 'not found'], 404)]);

    expect(chatModel()->availability())->toBe(ChatModelAvailability::ModelMissing);
});

test('availability reports a stopped server', function () {
    Http::fake(['*/api/show' => Http::failedConnection('Failed to connect to localhost port 11434: Connection refused')]);

    expect(chatModel()->availability())->toBe(ChatModelAvailability::ServerUnreachable);
});

test('availability is ready when the probe connects but times out', function () {
    Http::fake(['*/api/show' => Http::failedConnection('cURL error 28: Operation timed out after 2000 milliseconds')]);

    expect(chatModel()->availability())->toBe(ChatModelAvailability::Ready);
});

/** @param list<array<string, mixed>> $chunks */
function ollamaStream(array $chunks): string
{
    return implode('', array_map(fn (array $chunk): string => json_encode($chunk)."\n", $chunks));
}

test('a streamed reply is assembled from its pieces and reports the text written so far', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaStream([
        ['message' => ['role' => 'assistant', 'content' => 'Duna tem']],
        ['message' => ['role' => 'assistant', 'content' => ' 688 páginas.']],
        ['message' => ['role' => 'assistant', 'content' => ''], 'done' => true],
    ]))]);
    $texts = [];

    $reply = chatModel()->reply([ChatMessage::user('Oi')], [], function (string $text) use (&$texts) {
        $texts[] = $text;
    });

    expect($reply->content)->toBe('Duna tem 688 páginas.')
        ->and($texts)->toBe(['Duna tem', 'Duna tem 688 páginas.']);
});

test('tool calls spread over the stream are all collected', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaStream([
        ['message' => ['role' => 'assistant', 'content' => '', 'tool_calls' => [['function' => ['name' => 'get_queue', 'arguments' => []]]]]],
        ['message' => ['role' => 'assistant', 'content' => '', 'tool_calls' => [['function' => ['name' => 'reading_stats', 'arguments' => []]]]]],
    ]))]);

    $reply = chatModel()->reply([ChatMessage::user('Oi')]);

    expect(array_column($reply->toolCalls, 'name'))->toBe(['get_queue', 'reading_stats']);
});

test('an error sent in the middle of the stream is retried and then reported as a failed request', function () {
    Http::fake(['*/api/chat' => Http::response(ollamaStream([
        ['message' => ['role' => 'assistant', 'content' => 'Vou']],
        ['error' => 'model runner stopped'],
    ]))]);

    expect(fn () => chatModel()->reply([ChatMessage::user('Oi')]))
        ->toThrow(ChatModelRequestFailed::class, 'model runner stopped');
    Http::assertSentCount(2);
});

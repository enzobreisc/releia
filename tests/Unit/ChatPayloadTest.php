<?php

use App\Services\Ai\Chat\ChatMessage;
use App\Services\Ai\Chat\ChatReply;
use App\Services\Ai\Chat\ToolCall;
use App\Services\Ai\Chat\ToolDefinition;

test('a system message is serialised with its role and content', function () {
    expect(ChatMessage::system('Regras')->toArray())->toBe(['role' => 'system', 'content' => 'Regras']);
});

test('a user message is serialised with its role and content', function () {
    expect(ChatMessage::user('Oi')->toArray())->toBe(['role' => 'user', 'content' => 'Oi']);
});

test('an assistant message without calls has no tool_calls key', function () {
    expect(ChatMessage::assistant('Olá')->toArray())->toBe(['role' => 'assistant', 'content' => 'Olá']);
});

test('an assistant message with a call serialises the call as a function', function () {
    $message = ChatMessage::assistant('', [new ToolCall('buscar', ['autor' => 'Clarice'])]);

    expect($message->toArray())->toEqual([
        'role' => 'assistant',
        'content' => '',
        'tool_calls' => [['function' => ['name' => 'buscar', 'arguments' => (object) ['autor' => 'Clarice']]]]],
    );
});

test('a call with empty arguments is encoded as an empty object', function () {
    $json = json_encode(ChatMessage::assistant('', [new ToolCall('ler')])->toArray(), JSON_THROW_ON_ERROR);

    expect($json)->toContain('"arguments":{}');
});

test('a tool result is serialised with the tool name', function () {
    expect(ChatMessage::toolResult('buscar', '3 livros')->toArray())
        ->toBe(['role' => 'tool', 'content' => '3 livros', 'tool_name' => 'buscar']);
});

test('a tool definition is serialised as a function with an object schema', function () {
    $definition = new ToolDefinition('buscar', 'Busca livros', ['autor' => ['type' => 'string']], ['autor']);

    expect($definition->toArray())->toEqual([
        'type' => 'function',
        'function' => [
            'name' => 'buscar',
            'description' => 'Busca livros',
            'parameters' => [
                'type' => 'object',
                'properties' => (object) ['autor' => ['type' => 'string']],
                'required' => ['autor'],
            ],
        ],
    ]);
});

test('a tool definition without properties encodes them as an empty object', function () {
    $json = json_encode((new ToolDefinition('ler', 'Lê'))->toArray(), JSON_THROW_ON_ERROR);

    expect($json)->toContain('"properties":{}');
});

test('a reply reports whether it asks for tool calls', function () {
    expect((new ChatReply('Olá'))->hasToolCalls())->toBeFalse()
        ->and((new ChatReply('', [new ToolCall('buscar')]))->hasToolCalls())->toBeTrue();
});

test('a reply becomes an assistant message with the same content and calls', function () {
    $call = new ToolCall('buscar', ['autor' => 'Clarice']);

    expect((new ChatReply('Vou buscar.', [$call]))->toMessage())
        ->toEqual(ChatMessage::assistant('Vou buscar.', [$call]));
});

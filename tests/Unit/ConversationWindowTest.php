<?php

use App\Services\Ai\Chat\ChatMessage;
use App\Services\Ai\Chat\ConversationWindow;
use App\Services\Ai\Chat\ToolCall;

test('a history under the budget is returned untouched', function () {
    $history = [ChatMessage::user('Oi'), ChatMessage::assistant('Olá')];

    expect((new ConversationWindow)->fit($history))->toEqual($history);
});

test('the oldest turns are dropped first', function () {
    $history = [
        ChatMessage::user('antiga'),
        ChatMessage::assistant(str_repeat('a', 5000)),
        ChatMessage::user('intermediária'),
        ChatMessage::assistant(str_repeat('b', 5000)),
        ChatMessage::user('recente'),
        ChatMessage::assistant('ok'),
    ];

    $fitted = (new ConversationWindow)->fit($history);

    expect($fitted)->toEqual(array_slice($history, 2))
        ->and($fitted[0]->content)->toBe('intermediária');
});

test('the last turn is kept even when it alone is over the budget', function () {
    $history = [ChatMessage::user('antiga'), ChatMessage::assistant('x'), ChatMessage::user('recente'), ChatMessage::assistant(str_repeat('a', 12000))];

    expect((new ConversationWindow)->fit($history))->toEqual(array_slice($history, 2));
});

test('a tool call is never separated from its tool results', function () {
    $history = [
        ChatMessage::user('antiga'),
        ChatMessage::assistant('', [new ToolCall('search_library', ['titulo' => str_repeat('a', 9500)])]),
        ChatMessage::toolResult('search_library', '{"total":0}'),
        ChatMessage::user('recente'),
        ChatMessage::assistant('Não encontrei nada.'),
    ];

    expect((new ConversationWindow)->fit($history))->toEqual(array_slice($history, 3));
});

test('an oversized tool result in the last turn is shortened with a marker', function () {
    $history = [
        ChatMessage::user('pergunta'),
        ChatMessage::assistant('', [new ToolCall('get_queue')]),
        ChatMessage::toolResult('get_queue', str_repeat('x', 9500)),
        ChatMessage::assistant('ok'),
    ];

    $fitted = (new ConversationWindow)->fit($history);

    expect($fitted)->toHaveCount(4)
        ->and($fitted[2]->content)->toBe(str_repeat('x', 1500).'… [resultado cortado]')
        ->and($fitted[2]->toolName)->toBe('get_queue');
});

test('the longest tool result is shortened first and only as far as needed', function () {
    $history = [
        ChatMessage::user('pergunta'),
        ChatMessage::assistant('', [new ToolCall('get_queue')]),
        ChatMessage::toolResult('get_queue', str_repeat('x', 6000)),
        ChatMessage::toolResult('get_shopping_list', str_repeat('y', 4000)),
        ChatMessage::assistant('ok'),
    ];

    $fitted = (new ConversationWindow)->fit($history);

    expect($fitted[2]->content)->toBe(str_repeat('x', 1500).'… [resultado cortado]')
        ->and($fitted[3]->content)->toBe(str_repeat('y', 4000));
});

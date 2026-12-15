<?php

use App\Models\ChatConversation;
use App\Models\ChatEntry;
use App\Services\Ai\Chat\ChatMessage;
use App\Services\Ai\Chat\ToolCall;
use App\Services\ChatConversationService;
use Illuminate\Support\Carbon;

beforeEach(fn () => Carbon::setTestNow('2026-12-14 10:00:00'));

afterEach(fn () => Carbon::setTestNow());

test('a conversation takes its title from the first message without line breaks, cut to 60 characters', function () {
    $service = new ChatConversationService;

    $conversation = $service->start("Quero ler um livro\nsobre a história do Brasil colonial e dos engenhos de açúcar");

    expect($conversation->title)->toBe('Quero ler um livro sobre a história do Brasil colonial e dos…');
});

test('a short first message becomes the conversation title unchanged', function () {
    $conversation = (new ChatConversationService)->start('Quero ler Dom Casmurro');

    expect($conversation->title)->toBe('Quero ler Dom Casmurro');
});

test('a stored conversation rebuilds every kind of message in order', function () {
    $service = new ChatConversationService;
    $conversation = $service->start('Quero ler algo curto');
    $messages = [
        ChatMessage::user('Quero ler algo curto'),
        ChatMessage::assistant('', [new ToolCall('get_queue')]),
        ChatMessage::toolResult('get_queue', '{"count":0}'),
        ChatMessage::assistant('', [new ToolCall('search_library', ['query' => 'Machado'])]),
        ChatMessage::toolResult('search_library', '{"results":[]}'),
        ChatMessage::assistant('Não encontrei livros do Machado na sua estante.'),
    ];

    $service->append($conversation, $messages);

    expect($service->history($conversation))->toEqual($messages);
});

test('recent lists conversations by latest activity and respects the limit', function () {
    $service = new ChatConversationService;
    $first = $service->start('Primeira conversa');
    Carbon::setTestNow('2026-12-14 10:01:00');
    $second = $service->start('Segunda conversa');
    Carbon::setTestNow('2026-12-14 10:02:00');
    $third = $service->start('Terceira conversa');
    Carbon::setTestNow('2026-12-14 10:03:00');
    $service->append($first, [ChatMessage::user('Nova pergunta')]);

    expect($service->recent()->pluck('id')->all())->toBe([$first->id, $third->id, $second->id])
        ->and($service->recent(2)->pluck('id')->all())->toBe([$first->id, $third->id]);
});

function chatTurns(int $count): array
{
    return collect(range(1, $count))
        ->flatMap(fn (int $turn): array => [ChatMessage::user("pergunta {$turn}"), ChatMessage::assistant("resposta {$turn}")])
        ->all();
}

test('the history keeps only the most recent twelve turns, starting at a user message', function () {
    $service = new ChatConversationService;
    $conversation = $service->start('Primeira pergunta');
    $service->append($conversation, chatTurns(14));

    $history = $service->history($conversation);

    expect($history)->toHaveCount(24)
        ->and($history[0])->toEqual(ChatMessage::user('pergunta 3'))
        ->and($history[23]->content)->toBe('resposta 14');
});

test('the history can be limited to a number of recent turns', function () {
    $service = new ChatConversationService;
    $conversation = $service->start('Primeira pergunta');
    $service->append($conversation, chatTurns(3));

    expect($service->history($conversation, 1))->toEqual([ChatMessage::user('pergunta 3'), ChatMessage::assistant('resposta 3')])
        ->and($service->history($conversation, 2))->toHaveCount(4);
});

test('a conversation with fewer turns than the limit keeps all of them', function () {
    $service = new ChatConversationService;
    $conversation = $service->start('Primeira pergunta');
    $service->append($conversation, chatTurns(2));

    expect($service->history($conversation))->toHaveCount(4);
});

test('a turn keeps its tool results when the history starts at it', function () {
    $service = new ChatConversationService;
    $conversation = $service->start('Quero ler algo');
    $service->append($conversation, [
        ChatMessage::user('pergunta antiga'),
        ChatMessage::assistant('resposta antiga'),
        ChatMessage::user('pergunta com ferramenta'),
        ChatMessage::assistant('', [new ToolCall('get_queue')]),
        ChatMessage::toolResult('get_queue', '{"count":0}'),
        ChatMessage::assistant('Sua fila está vazia.'),
    ]);

    $history = $service->history($conversation, 1);

    expect($history)->toHaveCount(4)
        ->and($history[1]->toolCalls)->toHaveCount(1);
});

test('deleting a conversation deletes its entries', function () {
    $service = new ChatConversationService;
    $conversation = $service->start('Quero ler algo');
    $service->append($conversation, [ChatMessage::user('Quero ler algo'), ChatMessage::assistant('Claro.')]);

    $service->delete($conversation);

    expect(ChatConversation::query()->count())->toBe(0)
        ->and(ChatEntry::query()->count())->toBe(0);
});

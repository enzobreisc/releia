<?php

use App\Enums\ProposalKind;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatProposal;
use App\Services\Ai\Chat\ChatTurnContext;
use App\Services\Ai\Chat\Tools\ProposalPayload;
use App\Services\Ai\Chat\Tools\ProposeActionTool;
use App\Services\Ai\Chat\Tools\ToolArguments;

test('a proposal keeps the kind-specific payload of its action', function () {
    $proposal = ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Conversa'])->id,
        'kind' => ProposalKind::AddToQueue,
        'title' => 'Noites Brancas',
        'payload' => ['rating' => 4, 'note' => 'Lido em 2025'],
    ]);

    expect($proposal->refresh()->payload)->toBe(['rating' => 4, 'note' => 'Lido em 2025']);
});

test('a proposal without a payload reads it as null', function () {
    $proposal = ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Conversa'])->id,
        'kind' => ProposalKind::AddToQueue,
        'title' => 'Noites Brancas',
    ]);

    expect($proposal->refresh()->payload)->toBeNull();
});

test('the existing proposal kinds carry no payload', function (string $kind) {
    $arguments = new ToolArguments(['kind' => $kind, 'title' => 'Noites Brancas']);

    expect(ProposalPayload::fromArguments(ProposalKind::from($kind), $arguments))->toBe([]);
})->with(['add_to_queue', 'add_to_shopping', 'mark_want_to_read', 'save_suggestion']);

test('a proposal of a kind without payload stores no payload', function () {
    $conversation = ChatConversation::create(['title' => 'Fila']);
    app(ChatTurnContext::class)->start($conversation, ChatProposal::latestId());
    Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Noites Brancas']);

    app(ProposeActionTool::class)->run(new ToolArguments(['kind' => 'add_to_queue', 'title' => 'Noites Brancas']));

    expect(ChatProposal::sole()->payload)->toBeNull();
});

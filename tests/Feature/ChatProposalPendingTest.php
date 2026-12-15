<?php

use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Models\ChatConversation;
use App\Models\ChatProposal;
use App\Services\ChatProposalService;

test('the pending proposal of the same kind and title is found whatever the letter case', function () {
    $conversation = ChatConversation::create(['title' => 'Conversa']);
    $proposal = ChatProposal::create([
        'chat_conversation_id' => $conversation->id,
        'kind' => ProposalKind::AddToShopping,
        'title' => 'Noites Brancas',
    ]);

    $found = app(ChatProposalService::class)->pendingProposal($conversation, ProposalKind::AddToShopping, 'noites brancas');

    expect($found)->toBeInstanceOf(ChatProposal::class)
        ->and($found?->id)->toBe($proposal->id);
});

test('a pending proposal is found only in its own conversation, kind and title, and while pending', function () {
    $service = app(ChatProposalService::class);
    $conversation = ChatConversation::create(['title' => 'Conversa']);
    $proposal = ChatProposal::create([
        'chat_conversation_id' => $conversation->id,
        'kind' => ProposalKind::AddToQueue,
        'title' => 'Noites Brancas',
    ]);

    expect($service->pendingProposal(ChatConversation::create(['title' => 'Outra']), ProposalKind::AddToQueue, 'Noites Brancas'))->toBeNull()
        ->and($service->pendingProposal($conversation, ProposalKind::AddToShopping, 'Noites Brancas'))->toBeNull()
        ->and($service->pendingProposal($conversation, ProposalKind::AddToQueue, 'Outro Livro'))->toBeNull();

    $proposal->forceFill(['status' => ProposalStatus::Discarded])->save();

    expect($service->pendingProposal($conversation, ProposalKind::AddToQueue, 'Noites Brancas'))->toBeNull();
});

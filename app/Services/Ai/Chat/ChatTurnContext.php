<?php

namespace App\Services\Ai\Chat;

use App\Models\ChatConversation;
use Illuminate\Container\Attributes\Singleton;

#[Singleton]
final class ChatTurnContext
{
    private ?ChatConversation $conversation = null;

    private int $latestProposalId = 0;

    public function start(ChatConversation $conversation, int $latestProposalId): void
    {
        $this->conversation = $conversation;
        $this->latestProposalId = $latestProposalId;
    }

    public function conversation(): ?ChatConversation
    {
        return $this->conversation;
    }

    /** The newest proposal that existed when the turn started: the turn's own proposals have higher ids. */
    public function latestProposalId(): int
    {
        return $this->latestProposalId;
    }
}

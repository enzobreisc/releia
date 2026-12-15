<?php

namespace App\Services\Ai\Chat;

use App\Models\ChatConversation;

final readonly class TrackedProgress implements AgentProgress
{
    public function __construct(
        private AssistantTurnTracker $tracker,
        private ChatConversation $conversation,
    ) {}

    public function toolStarted(ToolCall $call): void
    {
        $this->tracker->toolStarted($this->conversation, $call->name);
    }
}

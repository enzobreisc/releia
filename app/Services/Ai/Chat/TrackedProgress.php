<?php

namespace App\Services\Ai\Chat;

use App\Models\ChatConversation;

final class TrackedProgress implements AgentProgress
{
    /** The page polls a few times a second, so writing every token to the cache would be wasted work. */
    private const SECONDS_BETWEEN_TEXT_WRITES = 0.15;

    private float $textWrittenAt = 0.0;

    public function __construct(
        private readonly AssistantTurnTracker $tracker,
        private readonly ChatConversation $conversation,
    ) {}

    public function toolStarted(ToolCall $call): void
    {
        $this->textWrittenAt = 0.0;
        $this->tracker->toolStarted($this->conversation, $call->name);
    }

    public function textStreamed(string $text): void
    {
        $now = microtime(true);

        if ($now - $this->textWrittenAt < self::SECONDS_BETWEEN_TEXT_WRITES) {
            return;
        }

        $this->textWrittenAt = $now;
        $this->tracker->textStreamed($this->conversation, $text);
    }
}

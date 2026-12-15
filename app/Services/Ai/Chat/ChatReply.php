<?php

namespace App\Services\Ai\Chat;

final readonly class ChatReply
{
    /** @param list<ToolCall> $toolCalls */
    public function __construct(
        public string $content,
        public array $toolCalls = [],
    ) {}

    public function hasToolCalls(): bool
    {
        return $this->toolCalls !== [];
    }

    public function toMessage(): ChatMessage
    {
        return ChatMessage::assistant($this->content, $this->toolCalls);
    }
}

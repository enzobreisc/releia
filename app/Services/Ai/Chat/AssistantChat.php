<?php

namespace App\Services\Ai\Chat;

use App\Models\ChatConversation;
use App\Services\ChatConversationService;

final class AssistantChat
{
    public function __construct(
        private ChatAgent $agent,
        private ChatConversationService $conversations,
    ) {}

    public function send(
        ChatConversation $conversation,
        string $text,
        AgentProgress $progress = new NullAgentProgress,
    ): AgentResult {
        // Stored first, so a proposal made during the turn points at this message.
        $this->conversations->append($conversation, [ChatMessage::user($text)]);

        $result = $this->agent->reply($this->conversations->history($conversation), $progress, $conversation->book);

        $this->conversations->append($conversation, $result->newMessages);

        return $result;
    }
}

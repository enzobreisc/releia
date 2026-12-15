<?php

namespace App\Services\Ai\Chat;

interface ChatModel
{
    /**
     * @param  list<ChatMessage>  $messages
     * @param  list<ToolDefinition>  $tools
     *
     * @throws ChatModelUnavailable
     * @throws ChatModelRequestFailed
     * @throws ChatModelTimedOut
     */
    public function reply(array $messages, array $tools = []): ChatReply;

    public function availability(): ChatModelAvailability;
}

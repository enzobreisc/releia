<?php

namespace App\Services\Ai\Chat;

use Closure;

interface ChatModel
{
    /**
     * @param  list<ChatMessage>  $messages
     * @param  list<ToolDefinition>  $tools
     * @param  (Closure(string): void)|null  $onText  receives the answer written so far, as it is generated
     *
     * @throws ChatModelUnavailable
     * @throws ChatModelRequestFailed
     * @throws ChatModelTimedOut
     */
    public function reply(array $messages, array $tools = [], ?Closure $onText = null): ChatReply;

    public function availability(): ChatModelAvailability;
}

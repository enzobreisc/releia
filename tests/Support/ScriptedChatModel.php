<?php

namespace Tests\Support;

use App\Services\Ai\Chat\ChatMessage;
use App\Services\Ai\Chat\ChatModel;
use App\Services\Ai\Chat\ChatModelAvailability;
use App\Services\Ai\Chat\ChatReply;
use App\Services\Ai\Chat\ToolDefinition;
use Closure;
use RuntimeException;
use Throwable;

final class ScriptedChatModel implements ChatModel
{
    /** @var list<list<ChatMessage>> */
    public array $receivedMessages = [];

    /** @var list<list<ToolDefinition>> */
    public array $receivedTools = [];

    /** @param list<ChatReply|Throwable> $script */
    public function __construct(private array $script) {}

    public function reply(array $messages, array $tools = [], ?Closure $onText = null): ChatReply
    {
        $this->receivedMessages[] = $messages;
        $this->receivedTools[] = $tools;

        if ($this->script === []) {
            throw new RuntimeException('The scripted chat model has no reply left.');
        }

        $next = array_shift($this->script);

        if ($next instanceof ChatReply && $onText !== null && $next->content !== '') {
            $onText($next->content);
        }

        if ($next instanceof Throwable) {
            throw $next;
        }

        return $next;
    }

    public function availability(): ChatModelAvailability
    {
        return ChatModelAvailability::Ready;
    }

    public function callCount(): int
    {
        return count($this->receivedMessages);
    }
}

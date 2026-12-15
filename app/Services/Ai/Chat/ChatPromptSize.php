<?php

namespace App\Services\Ai\Chat;

use App\Services\Ai\Chat\Tools\ToolRegistry;
use Illuminate\Support\Carbon;

/** What every model request carries before the conversation: the system prompt and the tool definitions. */
final readonly class ChatPromptSize
{
    public function __construct(private ToolRegistry $tools) {}

    public function characters(): int
    {
        $definitions = array_map(fn (ToolDefinition $tool): array => $tool->toArray(), $this->tools->definitions());

        return mb_strlen(ChatSystemPrompt::for(Carbon::now())->content)
            + mb_strlen(json_encode($definitions, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }
}

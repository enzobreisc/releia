<?php

namespace Tests\Support;

use App\Services\Ai\Chat\ToolDefinition;
use App\Services\Ai\Chat\Tools\ChatTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use RuntimeException;

final class FailingChatTool implements ChatTool
{
    public function definition(): ToolDefinition
    {
        return new ToolDefinition('quebra', 'Sempre falha');
    }

    public function run(ToolArguments $arguments): array
    {
        throw new RuntimeException('falha interna');
    }
}

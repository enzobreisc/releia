<?php

namespace Tests\Support;

use App\Services\Ai\Chat\ToolDefinition;
use App\Services\Ai\Chat\Tools\ChatTool;
use App\Services\Ai\Chat\Tools\ToolArguments;

final class CountingChatTool implements ChatTool
{
    public int $runs = 0;

    public function definition(): ToolDefinition
    {
        return new ToolDefinition('contar', 'Conta quantas vezes foi executada');
    }

    public function run(ToolArguments $arguments): array
    {
        $this->runs++;

        return ['runs' => $this->runs];
    }
}

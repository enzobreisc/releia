<?php

namespace Tests\Support;

use App\Services\Ai\Chat\ToolDefinition;
use App\Services\Ai\Chat\Tools\ChatTool;
use App\Services\Ai\Chat\Tools\ToolArguments;

final class LargeResultChatTool implements ChatTool
{
    private const DEFAULT_LENGTH = 12000;

    private const MAX_LENGTH = 20000;

    public function definition(): ToolDefinition
    {
        return new ToolDefinition('texto_grande', 'Devolve um texto longo', [
            'tamanho' => ['type' => 'integer'],
        ]);
    }

    public function run(ToolArguments $arguments): array
    {
        $length = $arguments->integer('tamanho', 0, self::MAX_LENGTH) ?? self::DEFAULT_LENGTH;

        return ['texto' => str_repeat('a', $length)];
    }
}

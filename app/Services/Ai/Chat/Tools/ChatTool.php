<?php

namespace App\Services\Ai\Chat\Tools;

use App\Services\Ai\Chat\ToolDefinition;

interface ChatTool
{
    public function definition(): ToolDefinition;

    /** @return array<string, mixed> */
    public function run(ToolArguments $arguments): array;
}

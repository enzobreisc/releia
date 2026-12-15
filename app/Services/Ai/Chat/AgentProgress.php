<?php

namespace App\Services\Ai\Chat;

interface AgentProgress
{
    public function toolStarted(ToolCall $call): void;
}

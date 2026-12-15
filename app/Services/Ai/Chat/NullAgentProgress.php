<?php

namespace App\Services\Ai\Chat;

final class NullAgentProgress implements AgentProgress
{
    public function toolStarted(ToolCall $call): void {}
}

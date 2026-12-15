<?php

namespace App\Services\Ai\Chat;

final class NullAgentProgress implements AgentProgress
{
    public function toolStarted(ToolCall $call): void {}

    public function textStreamed(string $text): void {}
}

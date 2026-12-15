<?php

namespace Tests\Support;

use App\Services\Ai\Chat\AgentProgress;
use App\Services\Ai\Chat\ToolCall;

final class RecordingAgentProgress implements AgentProgress
{
    /** @var list<string> */
    public array $toolNames = [];

    public function toolStarted(ToolCall $call): void
    {
        $this->toolNames[] = $call->name;
    }
}

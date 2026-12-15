<?php

namespace Tests\Support;

use App\Services\Ai\Chat\AgentProgress;
use App\Services\Ai\Chat\ToolCall;

final class RecordingAgentProgress implements AgentProgress
{
    /** @var list<string> */
    public array $toolNames = [];

    /** @var list<string> */
    public array $streamedTexts = [];

    public function toolStarted(ToolCall $call): void
    {
        $this->toolNames[] = $call->name;
    }

    public function textStreamed(string $text): void
    {
        $this->streamedTexts[] = $text;
    }
}

<?php

namespace App\Services\Ai\Chat;

interface AgentProgress
{
    public function toolStarted(ToolCall $call): void;

    /** The answer written so far; a later tool call means it was only a preamble. */
    public function textStreamed(string $text): void;
}

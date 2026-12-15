<?php

namespace App\Services\Ai\Chat;

final readonly class AgentResult
{
    /**
     * @param  list<ChatMessage>  $newMessages  everything produced during the turn, in order
     * @param  list<string>  $toolsUsed  distinct tool names in order of first use
     */
    public function __construct(
        public AgentOutcome $outcome,
        public string $answer = '',
        public array $newMessages = [],
        public array $toolsUsed = [],
        public ?ChatModelAvailability $availability = null,
    ) {}
}

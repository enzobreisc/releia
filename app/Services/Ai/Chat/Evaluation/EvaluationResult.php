<?php

namespace App\Services\Ai\Chat\Evaluation;

use App\Services\Ai\Chat\AgentOutcome;

final readonly class EvaluationResult
{
    /** @param list<string> $toolsUsed */
    public function __construct(
        public EvaluationCase $case,
        public AgentOutcome $outcome,
        public array $toolsUsed,
        public string $answer,
        public float $seconds,
    ) {}

    public function isToolChoiceRight(): bool
    {
        if ($this->case->acceptedTools === []) {
            return $this->toolsUsed === [];
        }

        return array_intersect($this->case->acceptedTools, $this->toolsUsed) !== [];
    }

    public function isAnswerRight(): bool
    {
        if ($this->case->acceptedAnswers === []) {
            return true;
        }

        return array_any(
            $this->case->acceptedAnswers,
            fn (string $accepted): bool => mb_stripos($this->answer, $accepted) !== false,
        );
    }

    public function isPassing(): bool
    {
        return $this->outcome === AgentOutcome::Answered && $this->isToolChoiceRight() && $this->isAnswerRight();
    }
}

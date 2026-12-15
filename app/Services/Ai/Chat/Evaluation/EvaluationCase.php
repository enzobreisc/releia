<?php

namespace App\Services\Ai\Chat\Evaluation;

final readonly class EvaluationCase
{
    /**
     * @param  list<string>  $acceptedTools  the first tool round must use at least one of these; empty means no tool at all
     * @param  list<string>  $acceptedAnswers  the answer must contain at least one of these, ignoring case; empty means any answer
     * @param  list<string>  $earlierQuestions  asked first, in the same conversation, so the question can refer to them
     */
    public function __construct(
        public string $question,
        public array $acceptedTools = [],
        public array $acceptedAnswers = [],
        public array $earlierQuestions = [],
    ) {}
}

<?php

namespace App\Services\Ai\Chat\Evaluation;

use App\Services\Ai\Chat\ChatAgent;
use App\Services\Ai\Chat\ChatMessage;

final readonly class AssistantEvaluator
{
    public function __construct(private ChatAgent $agent) {}

    public function evaluate(EvaluationCase $case): EvaluationResult
    {
        $history = $this->historyAfter($case->earlierQuestions);

        $start = microtime(true);
        $result = $this->agent->reply([...$history, ChatMessage::user($case->question)]);

        return new EvaluationResult(
            $case,
            $result->outcome,
            $result->toolsUsed,
            $result->answer,
            round(microtime(true) - $start, 1),
        );
    }

    /**
     * @param  list<string>  $questions
     * @return list<ChatMessage>
     */
    private function historyAfter(array $questions): array
    {
        $history = [];

        foreach ($questions as $question) {
            $history[] = ChatMessage::user($question);
            $history = [...$history, ...$this->agent->reply($history)->newMessages];
        }

        return $history;
    }
}

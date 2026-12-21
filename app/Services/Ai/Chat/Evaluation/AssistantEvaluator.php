<?php

namespace App\Services\Ai\Chat\Evaluation;

use App\Models\Book;
use App\Services\Ai\Chat\ChatAgent;
use App\Services\Ai\Chat\ChatMessage;

final readonly class AssistantEvaluator
{
    public function __construct(private ChatAgent $agent) {}

    public function evaluate(EvaluationCase $case): EvaluationResult
    {
        $openBook = $this->openBookOf($case);
        $history = $this->historyAfter($case->earlierQuestions, $openBook);

        $start = microtime(true);
        $result = $this->agent->reply([...$history, ChatMessage::user($case->question)], openBook: $openBook);

        return new EvaluationResult(
            $case,
            $result->outcome,
            $result->toolsUsed,
            $result->answer,
            round(microtime(true) - $start, 1),
        );
    }

    private function openBookOf(EvaluationCase $case): ?Book
    {
        return $case->openBookTitle === null ? null : Book::query()->where('title', $case->openBookTitle)->first();
    }

    /**
     * @param  list<string>  $questions
     * @return list<ChatMessage>
     */
    private function historyAfter(array $questions, ?Book $openBook): array
    {
        $history = [];

        foreach ($questions as $question) {
            $history[] = ChatMessage::user($question);
            $history = [...$history, ...$this->agent->reply($history, openBook: $openBook)->newMessages];
        }

        return $history;
    }
}

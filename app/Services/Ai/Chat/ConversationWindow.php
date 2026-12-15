<?php

namespace App\Services\Ai\Chat;

final class ConversationWindow
{
    /** The 4096-token context is shared with the answer and the tool definitions, so the history gets about 3000 tokens. */
    private const MAX_CHARACTERS = 9000;

    private const TRUNCATED_LENGTH = 1500;

    private const TRUNCATION_MARKER = '… [resultado cortado]';

    /**
     * @param  list<ChatMessage>  $history
     * @return list<ChatMessage>
     */
    public function fit(array $history): array
    {
        $turns = $this->turnsOf($history);
        $turnSizes = array_map($this->sizeOf(...), $turns);
        $total = array_sum($turnSizes);

        while (count($turns) > 1 && $total > self::MAX_CHARACTERS) {
            $total -= array_shift($turnSizes);
            array_shift($turns);
        }

        $messages = $this->flatten($turns);

        return $total > self::MAX_CHARACTERS ? $this->shortenToolResults($messages) : $messages;
    }

    /**
     * @param  list<ChatMessage>  $history
     * @return list<list<ChatMessage>>
     */
    private function turnsOf(array $history): array
    {
        $turns = [];

        foreach ($history as $message) {
            if ($turns === [] || $message->role === ChatRole::User) {
                $turns[] = [];
            }

            $turns[array_key_last($turns)][] = $message;
        }

        return $turns;
    }

    /**
     * @param  list<list<ChatMessage>>  $turns
     * @return list<ChatMessage>
     */
    private function flatten(array $turns): array
    {
        return array_merge([], ...$turns);
    }

    /**
     * @param  list<ChatMessage>  $messages
     * @return list<ChatMessage>
     */
    private function shortenToolResults(array $messages): array
    {
        $indexes = array_filter(
            array_keys($messages),
            fn (int $index): bool => $this->isShortenable($messages[$index]),
        );
        usort($indexes, fn (int $first, int $second): int => mb_strlen($messages[$second]->content) <=> mb_strlen($messages[$first]->content));

        $sizes = array_map($this->sizeOfMessage(...), $messages);
        $total = array_sum($sizes);

        foreach ($indexes as $index) {
            if ($total <= self::MAX_CHARACTERS) {
                break;
            }

            $shorter = $this->truncated($messages[$index]);
            $total += $this->sizeOfMessage($shorter) - $sizes[$index];
            $messages[$index] = $shorter;
        }

        return array_values($messages);
    }

    private function isShortenable(ChatMessage $message): bool
    {
        return $message->role === ChatRole::Tool
            && mb_strlen($message->content) > self::TRUNCATED_LENGTH
            && ! str_ends_with($message->content, self::TRUNCATION_MARKER);
    }

    private function truncated(ChatMessage $message): ChatMessage
    {
        return new ChatMessage(
            ChatRole::Tool,
            mb_substr($message->content, 0, self::TRUNCATED_LENGTH).self::TRUNCATION_MARKER,
            toolName: $message->toolName,
        );
    }

    /** @param array<ChatMessage> $messages */
    private function sizeOf(array $messages): int
    {
        return array_sum(array_map($this->sizeOfMessage(...), $messages));
    }

    private function sizeOfMessage(ChatMessage $message): int
    {
        return mb_strlen($message->content)
            + mb_strlen(json_encode($message->toolCalls, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }
}

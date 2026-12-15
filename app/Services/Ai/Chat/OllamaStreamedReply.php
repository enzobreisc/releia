<?php

namespace App\Services\Ai\Chat;

/** A streamed /api/chat body: one JSON object per line, each with the next piece of the message or an error. */
final readonly class OllamaStreamedReply
{
    /** @param list<mixed> $toolCalls */
    private function __construct(
        public string $content,
        public array $toolCalls,
        public ?string $error,
    ) {}

    public static function from(string $body): self
    {
        $content = '';
        $toolCalls = [];
        $error = null;

        foreach (explode("\n", $body) as $line) {
            $chunk = json_decode($line, true);

            if (! is_array($chunk)) {
                continue;
            }

            $error ??= is_string($chunk['error'] ?? null) ? $chunk['error'] : null;
            $content .= self::textOf($chunk);
            $toolCalls = [...$toolCalls, ...self::toolCallsOf($chunk)];
        }

        return new self($content, $toolCalls, $error);
    }

    /** @param array<mixed> $chunk */
    public static function textOf(array $chunk): string
    {
        $content = $chunk['message']['content'] ?? null;

        return is_string($content) ? $content : '';
    }

    /**
     * @param  array<mixed>  $chunk
     * @return list<mixed>
     */
    private static function toolCallsOf(array $chunk): array
    {
        $toolCalls = $chunk['message']['tool_calls'] ?? null;

        return is_array($toolCalls) ? array_values($toolCalls) : [];
    }
}

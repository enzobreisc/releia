<?php

namespace App\Services\Ai\Chat;

final readonly class ChatModelLimits
{
    /** Portuguese text and JSON tokenise at about three characters per token. */
    private const CHARACTERS_PER_TOKEN = 3;

    /** The system prompt and the tool definitions are sent on every round: ChatModelLimitsTest keeps this above their real size. */
    public const FIXED_PROMPT_TOKENS = 6500;

    private const MIN_HISTORY_CHARACTERS = 3000;

    public function __construct(
        public int $contextTokens,
        public int $answerTokens,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            config()->integer('services.ollama.context_tokens'),
            config()->integer('services.ollama.answer_tokens'),
        );
    }

    public function historyCharacters(): int
    {
        $historyTokens = $this->contextTokens - $this->answerTokens - self::FIXED_PROMPT_TOKENS;

        return max(self::MIN_HISTORY_CHARACTERS, $historyTokens * self::CHARACTERS_PER_TOKEN);
    }
}

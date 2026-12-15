<?php

namespace App\Services\Ai\Chat;

final readonly class ChatModelLimits
{
    /** Portuguese text and JSON tokenise at about three characters per token, a little under the measured 3.4. */
    private const CHARACTERS_PER_TOKEN = 3;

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

    /** @param int $promptCharacters what every request carries before the history, see ChatPromptSize */
    public function historyCharacters(int $promptCharacters): int
    {
        $availableCharacters = ($this->contextTokens - $this->answerTokens) * self::CHARACTERS_PER_TOKEN;

        return max(self::MIN_HISTORY_CHARACTERS, $availableCharacters - $promptCharacters);
    }
}

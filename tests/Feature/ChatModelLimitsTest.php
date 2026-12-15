<?php

use App\Services\Ai\Chat\ChatModelLimits;
use App\Services\Ai\Chat\ChatSystemPrompt;
use App\Services\Ai\Chat\Tools\ToolRegistry;

test('the history gets what the context leaves after the answer and the fixed prompt', function () {
    $limits = new ChatModelLimits(contextTokens: 16384, answerTokens: 1024);

    expect($limits->historyCharacters())->toBe((16384 - 1024 - ChatModelLimits::FIXED_PROMPT_TOKENS) * 3);
});

test('a context too small for the fixed prompt still keeps a minimum history', function () {
    expect((new ChatModelLimits(4096, 500))->historyCharacters())->toBe(3000);
});

test('the fixed prompt estimate covers the real system prompt and tool definitions', function () {
    $definitions = array_map(fn ($tool): array => $tool->toArray(), app(ToolRegistry::class)->definitions());
    $characters = mb_strlen(ChatSystemPrompt::for(now())->content)
        + mb_strlen(json_encode($definitions, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

    expect(ChatModelLimits::FIXED_PROMPT_TOKENS * 3)->toBeGreaterThanOrEqual($characters);
});

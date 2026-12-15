<?php

use App\Services\Ai\Chat\ChatModelLimits;
use App\Services\Ai\Chat\ChatPromptSize;
use App\Services\Ai\Chat\ChatSystemPrompt;

test('the history gets what the context leaves after the answer and the prompt', function () {
    $limits = new ChatModelLimits(contextTokens: 16384, answerTokens: 1024);

    expect($limits->historyCharacters(promptCharacters: 17000))->toBe((16384 - 1024) * 3 - 17000);
});

test('a context too small for the prompt still keeps a minimum history', function () {
    expect((new ChatModelLimits(4096, 500))->historyCharacters(promptCharacters: 17000))->toBe(3000);
});

test('the prompt size counts the system prompt and every tool definition', function () {
    $size = app(ChatPromptSize::class)->characters();

    $promptOnly = mb_strlen(ChatSystemPrompt::for(now())->content);

    expect($size)->toBeGreaterThan($promptOnly + 10000);
});

test('the default configuration leaves room for a long history', function () {
    $limits = ChatModelLimits::fromConfig();

    expect($limits->historyCharacters(app(ChatPromptSize::class)->characters()))->toBeGreaterThan(20000);
});

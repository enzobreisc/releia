<?php

use App\Services\Ai\Chat\ChatTimeBudget;

test('each limit of a turn sits above the worst case of the turn inside it', function () {
    $worstCase = ChatTimeBudget::AGENT_SECONDS + config('services.ollama.timeout') + ChatTimeBudget::TOOL_SECONDS;

    expect($worstCase)->toBeLessThan(ChatTimeBudget::JOB_SECONDS)
        ->and(ChatTimeBudget::JOB_SECONDS)->toBeLessThan(config('nativephp.queue_workers.default.timeout'))
        ->and(config('nativephp.queue_workers.default.timeout'))->toBeLessThan(config('queue.connections.database.retry_after'));
});

test('the worker and the retry limit use the budget constants', function () {
    expect(config('nativephp.queue_workers.default.timeout'))->toBe(ChatTimeBudget::WORKER_SECONDS)
        ->and(config('queue.connections.database.retry_after'))->toBe(ChatTimeBudget::RETRY_AFTER_SECONDS);
});

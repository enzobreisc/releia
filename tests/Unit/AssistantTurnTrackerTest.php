<?php

use App\Models\ChatConversation;
use App\Services\Ai\Chat\AgentOutcome;
use App\Services\Ai\Chat\AssistantTurnTracker;
use App\Services\Ai\Chat\ChatModelAvailability;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Support\Carbon;

beforeEach(fn () => Carbon::setTestNow('2026-12-14 10:00:00'));

afterEach(fn () => Carbon::setTestNow());

function trackerAndConversation(): array
{
    $conversation = new ChatConversation;
    $conversation->id = 7;

    return [new AssistantTurnTracker(new Repository(new ArrayStore)), $conversation];
}

test('a conversation without a stored turn is idle', function () {
    [$tracker, $conversation] = trackerAndConversation();

    expect($tracker->state($conversation))->toBe([
        'status' => 'idle',
        'text' => null,
        'steps' => [],
        'partial' => '',
        'outcome' => null,
        'availability' => null,
    ])->and($tracker->isRunning($conversation))->toBeFalse();
});

test('a started turn is running with its text and no steps yet', function () {
    [$tracker, $conversation] = trackerAndConversation();

    $tracker->start($conversation, 'Quanto li este ano?');

    expect($tracker->state($conversation))->toMatchArray([
        'status' => 'running',
        'text' => 'Quanto li este ano?',
        'steps' => [],
    ])->and($tracker->isRunning($conversation))->toBeTrue();
});

test('tool steps are kept in the order they started', function () {
    [$tracker, $conversation] = trackerAndConversation();
    $tracker->start($conversation, 'Oi');

    $tracker->toolStarted($conversation, 'get_queue');
    $tracker->toolStarted($conversation, 'reading_stats');

    expect($tracker->state($conversation)['steps'])->toBe(['get_queue', 'reading_stats']);
});

test('a finished turn keeps its outcome and model availability', function () {
    [$tracker, $conversation] = trackerAndConversation();
    $tracker->start($conversation, 'Oi');

    $tracker->finish($conversation, AgentOutcome::ModelUnavailable, ChatModelAvailability::ModelMissing);

    expect($tracker->state($conversation))->toMatchArray([
        'status' => 'done',
        'outcome' => 'model_unavailable',
        'availability' => 'model_missing',
    ])->and($tracker->isRunning($conversation))->toBeFalse();
});

test('a finished turn without availability reports none', function () {
    [$tracker, $conversation] = trackerAndConversation();
    $tracker->start($conversation, 'Oi');

    $tracker->finish($conversation, AgentOutcome::Answered);

    expect($tracker->state($conversation))->toMatchArray(['status' => 'done', 'outcome' => 'answered', 'availability' => null]);
});

test('a failed turn ends done with the error outcome', function () {
    [$tracker, $conversation] = trackerAndConversation();
    $tracker->start($conversation, 'Oi');

    $tracker->fail($conversation);

    expect($tracker->state($conversation))->toMatchArray(['status' => 'done', 'outcome' => 'error']);
});

test('a running turn older than three minutes counts as failed', function () {
    [$tracker, $conversation] = trackerAndConversation();
    $tracker->start($conversation, 'Oi');

    Carbon::setTestNow('2026-12-14 10:03:01');

    expect($tracker->state($conversation))->toMatchArray(['status' => 'done', 'outcome' => 'error'])
        ->and($tracker->isRunning($conversation))->toBeFalse();
});

test('a running turn younger than three minutes is still running', function () {
    [$tracker, $conversation] = trackerAndConversation();
    $tracker->start($conversation, 'Oi');

    Carbon::setTestNow('2026-12-14 10:03:00');

    expect($tracker->isRunning($conversation))->toBeTrue();
});

test('clearing forgets the turn, and late updates do not bring it back', function () {
    [$tracker, $conversation] = trackerAndConversation();
    $tracker->start($conversation, 'Oi');

    $tracker->clear($conversation);
    $tracker->toolStarted($conversation, 'get_queue');
    $tracker->finish($conversation, AgentOutcome::Answered);

    expect($tracker->state($conversation)['status'])->toBe('idle');
});

test('the text written so far is shown until a tool starts or the turn ends', function () {
    [$tracker, $conversation] = trackerAndConversation();
    $tracker->start($conversation, 'Oi');

    $tracker->textStreamed($conversation, 'Vou verificar');
    expect($tracker->state($conversation)['partial'])->toBe('Vou verificar');

    $tracker->toolStarted($conversation, 'get_queue');
    expect($tracker->state($conversation)['partial'])->toBe('');

    $tracker->textStreamed($conversation, 'Sua fila');
    $tracker->finish($conversation, AgentOutcome::Answered);
    expect($tracker->state($conversation)['partial'])->toBe('');
});

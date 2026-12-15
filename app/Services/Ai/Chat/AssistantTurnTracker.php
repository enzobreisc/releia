<?php

namespace App\Services\Ai\Chat;

use App\Models\ChatConversation;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;

final class AssistantTurnTracker
{
    private const KEY_PREFIX = 'assistant.turn.';

    private const TTL_MINUTES = 10;

    /** A worker that died mid-turn never finishes it; past this age the turn counts as failed. */
    private const STALE_AFTER_SECONDS = 180;

    private const OUTCOME_ERROR = 'error';

    private const STATUS_IDLE = 'idle';

    private const STATUS_RUNNING = 'running';

    private const STATUS_DONE = 'done';

    public function __construct(private Repository $cache) {}

    public function start(ChatConversation $conversation, string $text): void
    {
        $this->put($conversation, [
            'status' => self::STATUS_RUNNING,
            'text' => $text,
            'steps' => [],
            'partial' => '',
            'started_at' => Carbon::now()->getTimestamp(),
        ]);
    }

    public function isRunning(ChatConversation $conversation): bool
    {
        return $this->state($conversation)['status'] === self::STATUS_RUNNING;
    }

    public function toolStarted(ChatConversation $conversation, string $toolName): void
    {
        $this->update($conversation, fn (array $record): array => [
            ...$record,
            'steps' => [...$record['steps'], $toolName],
            'partial' => '',
        ]);
    }

    public function textStreamed(ChatConversation $conversation, string $text): void
    {
        $this->update($conversation, fn (array $record): array => [...$record, 'partial' => $text]);
    }

    public function finish(ChatConversation $conversation, AgentOutcome $outcome, ?ChatModelAvailability $availability = null): void
    {
        $this->update($conversation, fn (array $record): array => [
            ...$record,
            'status' => self::STATUS_DONE,
            'partial' => '',
            'outcome' => $outcome->value,
            'availability' => $availability?->value,
        ]);
    }

    public function fail(ChatConversation $conversation): void
    {
        $this->update($conversation, fn (array $record): array => [
            ...$record,
            'status' => self::STATUS_DONE,
            'partial' => '',
            'outcome' => self::OUTCOME_ERROR,
        ]);
    }

    /** @return array{status: string, text: string|null, steps: list<string>, partial: string, outcome: string|null, availability: string|null} */
    public function state(ChatConversation $conversation): array
    {
        $record = $this->cache->get($this->key($conversation));

        if (! is_array($record)) {
            return [
                'status' => self::STATUS_IDLE,
                'text' => null,
                'steps' => [],
                'partial' => '',
                'outcome' => null,
                'availability' => null,
            ];
        }

        if ($this->isStale($record)) {
            $record = [...$record, 'status' => self::STATUS_DONE, 'outcome' => self::OUTCOME_ERROR];
        }

        return [
            'status' => $record['status'],
            'text' => $record['text'],
            'steps' => $record['steps'],
            'partial' => $record['partial'] ?? '',
            'outcome' => $record['outcome'] ?? null,
            'availability' => $record['availability'] ?? null,
        ];
    }

    public function clear(ChatConversation $conversation): void
    {
        $this->cache->forget($this->key($conversation));
    }

    /** @param  array<string, mixed>  $record */
    private function isStale(array $record): bool
    {
        if ($record['status'] !== self::STATUS_RUNNING) {
            return false;
        }

        return Carbon::now()->getTimestamp() - $record['started_at'] > self::STALE_AFTER_SECONDS;
    }

    /** @param  callable(array<string, mixed>): array<string, mixed>  $change */
    private function update(ChatConversation $conversation, callable $change): void
    {
        $record = $this->cache->get($this->key($conversation));

        if (! is_array($record)) {
            return;
        }

        $this->put($conversation, $change($record));
    }

    /** @param  array<string, mixed>  $record */
    private function put(ChatConversation $conversation, array $record): void
    {
        $this->cache->put($this->key($conversation), $record, Carbon::now()->addMinutes(self::TTL_MINUTES));
    }

    private function key(ChatConversation $conversation): string
    {
        return self::KEY_PREFIX.$conversation->id;
    }
}

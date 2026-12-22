<?php

namespace App\Services;

use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatEntry;
use App\Services\Ai\Chat\ChatMessage;
use App\Services\Ai\Chat\ChatRole;
use App\Services\Ai\Chat\ToolCall;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatConversationService
{
    private const TITLE_LENGTH = 60;

    private const TITLE_ELLIPSIS = '…';

    private const RECENT_LIMIT = 20;

    private const HISTORY_TURNS = 12;

    public function start(string $firstMessage, ?Book $book = null): ChatConversation
    {
        return ChatConversation::create(['title' => $this->titleFrom($firstMessage), 'book_id' => $book?->id]);
    }

    public function forgetBook(ChatConversation $conversation): void
    {
        $conversation->update(['book_id' => null]);
    }

    /** @return list<ChatMessage> */
    public function history(ChatConversation $conversation, int $turns = self::HISTORY_TURNS): array
    {
        $firstEntryId = $this->firstEntryOfRecentTurns($conversation, $turns);

        return array_values($conversation->entries()
            ->when($firstEntryId !== null, fn (Builder $entries) => $entries->where('id', '>=', $firstEntryId))
            ->get()
            ->map($this->messageOf(...))
            ->all());
    }

    /** A turn starts at a user message, so the history never begins in the middle of one. */
    private function firstEntryOfRecentTurns(ChatConversation $conversation, int $turns): ?int
    {
        $entryId = $conversation->entries()
            ->reorder('id', 'desc')
            ->where('role', ChatRole::User)
            ->skip($turns - 1)
            ->take(1)
            ->value('id');

        return $entryId === null ? null : (int) $entryId;
    }

    /** @param list<ChatMessage> $messages */
    public function append(ChatConversation $conversation, array $messages): void
    {
        DB::transaction(function () use ($conversation, $messages) {
            foreach ($messages as $message) {
                $conversation->entries()->create($this->attributesOf($message));
            }

            $conversation->touch();
        });
    }

    /** @return Collection<int, ChatConversation> */
    public function recent(int $limit = self::RECENT_LIMIT): Collection
    {
        return ChatConversation::query()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function delete(ChatConversation $conversation): void
    {
        $conversation->delete();
    }

    private function titleFrom(string $message): string
    {
        return Str::limit(Str::squish($message), self::TITLE_LENGTH, self::TITLE_ELLIPSIS);
    }

    private function messageOf(ChatEntry $entry): ChatMessage
    {
        return new ChatMessage(
            $entry->role,
            $entry->content,
            $this->toolCallsOf($entry),
            $entry->tool_name,
        );
    }

    /** @return list<ToolCall> */
    private function toolCallsOf(ChatEntry $entry): array
    {
        return array_map(
            fn (array $call) => new ToolCall($call['name'], $call['arguments']),
            $entry->tool_calls ?? [],
        );
    }

    /** @return array<string, mixed> */
    private function attributesOf(ChatMessage $message): array
    {
        return [
            'role' => $message->role,
            'content' => $message->content,
            'tool_calls' => $this->toolCallsArrayOf($message),
            'tool_name' => $message->toolName,
        ];
    }

    /** @return list<array{name: string, arguments: array<string, mixed>}>|null */
    private function toolCallsArrayOf(ChatMessage $message): ?array
    {
        if ($message->toolCalls === []) {
            return null;
        }

        return array_map(
            fn (ToolCall $call) => ['name' => $call->name, 'arguments' => $call->arguments],
            $message->toolCalls,
        );
    }
}

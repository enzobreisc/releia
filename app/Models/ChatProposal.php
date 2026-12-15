<?php

namespace App\Models;

use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An action the assistant suggests. Nothing changes in the library until the user confirms it.
 * The title is an empty string for a proposal that has no book (set_goal).
 *
 * @property int $id
 * @property int $chat_conversation_id
 * @property int|null $after_entry_id
 * @property ProposalKind $kind
 * @property ProposalStatus $status
 * @property int|null $book_id
 * @property string $title
 * @property string|null $author
 * @property array<string, mixed>|null $candidate the book found by find_books, for a save_suggestion proposal
 * @property array<string, mixed>|null $payload the kind-specific values of the action (rating, status, note, goal)
 * @property array<string, mixed>|null $result
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read ChatConversation $conversation
 * @property-read Book|null $book
 */
#[Fillable(['chat_conversation_id', 'after_entry_id', 'kind', 'status', 'book_id', 'title', 'author', 'candidate', 'payload', 'result'])]
class ChatProposal extends Model
{
    public static function latestId(): int
    {
        return (int) static::query()->max('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'after_entry_id' => 'integer',
            'kind' => ProposalKind::class,
            'status' => ProposalStatus::class,
            'book_id' => 'integer',
            'candidate' => 'array',
            'payload' => 'array',
            'result' => 'array',
        ];
    }

    /**
     * @return BelongsTo<ChatConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'chat_conversation_id');
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}

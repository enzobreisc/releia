<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property int|null $book_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Book|null $book
 * @property-read Collection<int, ChatEntry> $entries
 * @property-read Collection<int, ChatProposal> $proposals
 */
#[Fillable(['title', 'book_id'])]
class ChatConversation extends Model
{
    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return HasMany<ChatEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(ChatEntry::class)->orderBy('id');
    }

    /**
     * @return HasMany<ChatProposal, $this>
     */
    public function proposals(): HasMany
    {
        return $this->hasMany(ChatProposal::class, 'chat_conversation_id')->orderBy('id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, ChatEntry> $entries
 * @property-read Collection<int, ChatProposal> $proposals
 */
#[Fillable(['title'])]
class ChatConversation extends Model
{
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

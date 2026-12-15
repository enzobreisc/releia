<?php

namespace App\Models;

use App\Services\Ai\Chat\ChatRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $chat_conversation_id
 * @property ChatRole $role
 * @property string $content
 * @property list<array{name: string, arguments: array<string, mixed>}>|null $tool_calls
 * @property string|null $tool_name
 * @property Carbon $created_at
 * @property-read ChatConversation $conversation
 */
#[Fillable(['role', 'content', 'tool_calls', 'tool_name'])]
class ChatEntry extends Model
{
    protected $table = 'chat_entries';

    // Entries are written once and never edited, so the table has no updated_at column.
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => ChatRole::class,
            'tool_calls' => 'array',
        ];
    }

    /**
     * @return BelongsTo<ChatConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'chat_conversation_id');
    }
}

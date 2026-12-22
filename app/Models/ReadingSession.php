<?php

namespace App\Models;

use Database\Factories\ReadingSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * page_from..page_to is the position the session covered, both ends included. pages_read is what
 * counts as read: the whole range unless the reader said part of it was skipped. A reread does not
 * move the reading's current page.
 *
 * @property int $id
 * @property int $reading_id
 * @property Carbon $read_on
 * @property int $page_from
 * @property int $page_to
 * @property int $pages_read
 * @property bool $is_reread
 * @property int|null $minutes
 * @property Carbon|null $started_at
 * @property Carbon|null $ended_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Reading $reading
 */
#[Fillable(['read_on', 'page_from', 'page_to', 'pages_read', 'is_reread', 'minutes', 'started_at', 'ended_at'])]
class ReadingSession extends Model
{
    /** @use HasFactory<ReadingSessionFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (self $session): void {
            $session->pages_read ??= max(0, $session->page_to - $session->page_from + 1);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_on' => 'date',
            'page_from' => 'integer',
            'page_to' => 'integer',
            'pages_read' => 'integer',
            'is_reread' => 'boolean',
            'minutes' => 'integer',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Reading, $this>
     */
    public function reading(): BelongsTo
    {
        return $this->belongsTo(Reading::class);
    }

    public function pages(): int
    {
        return $this->pages_read;
    }
}

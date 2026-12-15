<?php

namespace App\Models;

use App\Enums\ReadingStatus;
use Database\Factories\ReadingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * A single pass through a book. A book can have several (rereads).
 *
 * @property int $id
 * @property int $book_id
 * @property ReadingStatus $status
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property int $current_page
 * @property int|null $rating
 * @property string|null $review
 * @property string|null $abandon_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Book $book
 * @property-read Collection<int, ReadingSession> $sessions
 */
#[Fillable(['status', 'started_at', 'finished_at', 'current_page', 'rating', 'review', 'abandon_reason'])]
class Reading extends Model
{
    public const MIN_RATING = 1;

    public const MAX_RATING = 5;

    /** @use HasFactory<ReadingFactory> */
    use HasFactory;

    protected $attributes = [
        'current_page' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReadingStatus::class,
            'started_at' => 'date',
            'finished_at' => 'date',
            'current_page' => 'integer',
            'rating' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return HasMany<ReadingSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(ReadingSession::class);
    }

    /**
     * Only each book's most recent reading, so a reread does not count twice.
     *
     * @param  Builder<Reading>  $query
     */
    #[Scope]
    protected function current(Builder $query): void
    {
        $query->whereIn('id', static::query()->selectRaw('max(id)')->groupBy('book_id'));
    }

    /**
     * Share of the book read, in whole percent; null when the page count is unknown.
     */
    public static function percentOf(int $currentPage, ?int $pages): ?int
    {
        return $pages !== null && $pages > 0 ? min(100, (int) round($currentPage / $pages * 100)) : null;
    }

    /**
     * @return Builder<Reading>
     */
    public static function currentRatingOfBook(): Builder
    {
        return Reading::query()
            ->select('rating')
            ->whereColumn('readings.book_id', 'books.id')
            ->latest('id')
            ->limit(1);
    }

    /**
     * @return Builder<Reading>
     */
    public static function currentFinishedAtOfBook(): Builder
    {
        return Reading::query()
            ->select('finished_at')
            ->whereColumn('readings.book_id', 'books.id')
            ->latest('id')
            ->limit(1);
    }

    /**
     * @return Collection<string, int>
     */
    public static function countByCurrentStatus(): Collection
    {
        return static::query()
            ->current()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');
    }
}

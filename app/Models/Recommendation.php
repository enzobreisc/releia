<?php

namespace App\Models;

use App\Enums\RecommendationOrigin;
use App\Enums\RecommendationStatus;
use Database\Factories\RecommendationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string|null $author
 * @property string|null $isbn_13
 * @property string|null $cover_url
 * @property string|null $work_key
 * @property string $reason
 * @property int|null $pages
 * @property int|null $based_on_book_id
 * @property RecommendationOrigin|null $origin
 * @property RecommendationStatus $status
 * @property Carbon $created_at
 * @property-read Book|null $basedOn
 */
#[Fillable(['title', 'author', 'isbn_13', 'cover_url', 'work_key', 'reason', 'pages', 'based_on_book_id', 'origin', 'status'])]
class Recommendation extends Model
{
    /** @use HasFactory<RecommendationFactory> */
    use HasFactory;

    // The table has no updated_at column.
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RecommendationStatus::class,
            'origin' => RecommendationOrigin::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function basedOn(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'based_on_book_id');
    }
}

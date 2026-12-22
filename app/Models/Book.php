<?php

namespace App\Models;

use App\Enums\BookSource;
use App\Support\BookIdentity;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string|null $isbn_13
 * @property string|null $isbn_10
 * @property string $title
 * @property string|null $subtitle
 * @property string|null $publisher
 * @property int|null $published_year
 * @property int|null $pages
 * @property string|null $genre
 * @property string|null $series
 * @property int|null $series_position
 * @property int|null $shelf_position
 * @property int|null $bookshelf_id
 * @property bool $is_lying_down
 * @property string|null $description
 * @property string|null $cover_path
 * @property string|null $spine_color
 * @property string|null $spine_path
 * @property int $spine_version
 * @property BookSource $source
 * @property string $search_text
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Author> $authors
 * @property-read Collection<int, Reading> $readings
 * @property-read Reading|null $currentReading
 */
#[Fillable([
    'isbn_13', 'isbn_10', 'title', 'subtitle', 'publisher', 'published_year',
    'pages', 'genre', 'series', 'series_position', 'description', 'cover_path', 'spine_color', 'spine_path', 'spine_version', 'source',
    'is_lying_down',
])]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    protected $attributes = [
        'search_text' => '',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => BookSource::class,
            'published_year' => 'integer',
            'pages' => 'integer',
            'series_position' => 'integer',
            'shelf_position' => 'integer',
            'bookshelf_id' => 'integer',
            'spine_version' => 'integer',
            'is_lying_down' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Author, $this>
     */
    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class)
            ->withPivot('position')
            ->orderByPivot('position');
    }

    /**
     * @return HasMany<Reading, $this>
     */
    public function readings(): HasMany
    {
        return $this->hasMany(Reading::class);
    }

    /**
     * The most recent reading decides the book's shelf.
     *
     * @return HasOne<Reading, $this>
     */
    public function currentReading(): HasOne
    {
        return $this->hasOne(Reading::class)->latestOfMany();
    }

    /**
     * A name that differs from an existing author only by accents or case reuses that
     * author ("Dostoievski" is "Dostoiévski").
     *
     * @param  list<string>  $names
     */
    public function syncAuthors(array $names): void
    {
        $authorsByKey = Author::query()->get()->keyBy(fn (Author $author) => BookIdentity::normalize($author->name));
        $ids = [];

        foreach (array_values(array_unique(array_filter(array_map('trim', $names)))) as $position => $name) {
            $key = BookIdentity::normalize($name);
            $author = $authorsByKey->get($key) ?? Author::create(['name' => $name]);
            $authorsByKey->put($key, $author);
            $ids[$author->id] = ['position' => $position];
        }

        $this->authors()->sync($ids);
        $this->unsetRelation('authors');
    }

    public function refreshSearchText(): void
    {
        $this->search_text = self::normalizeSearch(implode(' ', array_filter([
            $this->title,
            $this->subtitle,
            $this->authors->pluck('name')->implode(' '),
            $this->isbn_13,
            $this->isbn_10,
        ])));

        $this->save();
    }

    /**
     * Every word of the search must appear in the title, subtitle, authors or ISBN, ignoring accents and case.
     *
     * @param  Builder<Book>  $query
     */
    #[Scope]
    protected function matchingSearch(Builder $query, string $search): void
    {
        $normalized = self::normalizeSearch($search);

        if ($normalized === '') {
            return;
        }

        foreach (explode(' ', $normalized) as $term) {
            $query->where('search_text', 'like', '%'.$term.'%');
        }
    }

    public static function normalizeSearch(string $value): string
    {
        return Str::of($value)->ascii()->lower()->squish()->toString();
    }
}

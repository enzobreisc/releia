<?php

namespace App\Services;

use App\Enums\ReadingStatus;
use App\Http\Presenters\BookPresenter;
use App\Models\Author;
use App\Models\Book;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Per-author numbers for the authors list: ownership, reading, rating and share of all
 * reading. Spellings of the same person are one card (AuthorGroups), named after the
 * spelling with the most books.
 */
class AuthorIndex
{
    private const int RATING_PRECISION = 1;

    public function __construct(private readonly AuthorGroups $groups) {}

    /**
     * @return array{authors: list<array<string, mixed>>, authors_with_read_books: int}
     */
    public function build(): array
    {
        $authors = Author::query()
            ->with(['books' => fn ($query) => $query->with('currentReading')])
            ->has('books')
            ->orderByRaw('name COLLATE NOCASE')
            ->get();

        $totalPagesRead = $this->pagesRead($authors->flatMap->books->unique('id'));

        $rows = collect($this->groups->of($authors))
            ->map(fn (EloquentCollection $group) => $this->row($group, $totalPagesRead))
            ->sortBy(fn (array $row) => Str::lower(Str::ascii($row['name'])))
            ->values();

        return [
            'authors' => array_values($rows->all()),
            'authors_with_read_books' => $rows->where('read', '>', 0)->count(),
        ];
    }

    /**
     * @param  EloquentCollection<int, Author>  $group
     * @return array<string, mixed>
     */
    private function row(EloquentCollection $group, int $totalPagesRead): array
    {
        $author = $group->sortByDesc(fn (Author $spelling) => $spelling->books->count())->first();
        $books = $group->flatMap(fn (Author $spelling) => $spelling->books)->unique('id');
        $readBooks = $books->filter(fn (Book $book) => $this->isRead($book));
        $pagesRead = $this->pagesRead($readBooks);
        $ratings = $readBooks->map(fn (Book $book) => $book->currentReading?->rating)->filter();

        return [
            'id' => $author->id,
            'name' => $author->name,
            'photo_url' => $author->photoUrl() ?? $group->map->photoUrl()->filter()->first(),
            'owned' => $books->count(),
            'read' => $readBooks->count(),
            'pages_read' => $pagesRead,
            'average_rating' => $ratings->isEmpty() ? null : round($ratings->avg(), self::RATING_PRECISION),
            'reading_share' => $totalPagesRead === 0 ? null : (int) round($pagesRead / $totalPagesRead * 100),
            'last_finished_title' => $this->lastFinished($readBooks)?->title,
            'books' => $books
                ->sortBy([fn (Book $a, Book $b) => $this->isRead($b) <=> $this->isRead($a), ['title', 'asc']])
                ->map(fn (Book $book) => [
                    'id' => $book->id,
                    'title' => $book->title,
                    'cover_url' => BookPresenter::coverUrl($book),
                    'is_read' => $this->isRead($book),
                ])
                ->values()
                ->all(),
        ];
    }

    private function isRead(Book $book): bool
    {
        return $book->currentReading?->status === ReadingStatus::Read;
    }

    /**
     * @param  Collection<int, Book>  $books
     */
    private function pagesRead(Collection $books): int
    {
        return $books->filter(fn (Book $book) => $this->isRead($book))->sum('pages');
    }

    /**
     * @param  Collection<int, Book>  $readBooks
     */
    private function lastFinished(Collection $readBooks): ?Book
    {
        return $readBooks
            ->sortByDesc(fn (Book $book) => [$book->currentReading?->finished_at, $book->currentReading?->id])
            ->first();
    }
}

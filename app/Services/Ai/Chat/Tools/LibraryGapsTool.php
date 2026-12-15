<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\ReadingStatus;
use App\Models\Author;
use App\Models\Reading;
use App\Services\Ai\Chat\ToolDefinition;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class LibraryGapsTool implements ChatTool
{
    private const LIMIT = 10;

    private const SINGLE_BOOK_COUNT = 1;

    private const UNDERREPRESENTED_MAX_BOOKS = 2;

    private const STALLED_LIMIT = 5;

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'library_gaps',
            description: 'Lacunas na biblioteca: autores com um único livro, gêneros sub-representados e livros "quero ler" parados há mais tempo. '.
                'Não recebe filtros.',
        );
    }

    public function run(ToolArguments $arguments): array
    {
        return [
            'authors_with_single_book' => $this->authorsWithSingleBook(),
            'underrepresented_genres' => $this->underrepresentedGenres(),
            'stalled_want_to_read' => $this->stalledWantToRead(),
        ];
    }

    /** @return array{total: int, list: list<array{author: string, title: string}>} */
    private function authorsWithSingleBook(): array
    {
        $bookCountsPerAuthor = DB::table('author_book')
            ->select('author_id')
            ->groupBy('author_id')
            ->havingRaw('COUNT(*) = ?', [self::SINGLE_BOOK_COUNT]);

        $pairs = DB::table('authors')
            ->join('author_book', 'author_book.author_id', '=', 'authors.id')
            ->join('books', 'books.id', '=', 'author_book.book_id')
            ->whereIn('authors.id', $bookCountsPerAuthor)
            ->select('authors.name AS author', 'books.title');

        return [
            'total' => $pairs->count(),
            'list' => array_values((clone $pairs)
                ->orderBy('authors.name')
                ->orderBy('authors.id')
                ->limit(self::LIMIT)
                ->get()
                ->map(fn (object $pair): array => ['author' => (string) $pair->author, 'title' => (string) $pair->title])
                ->all()),
        ];
    }

    /** @return array{threshold: int, list: list<array{genre: string, books: int}>, largest_genre: ?array{genre: string, books: int}} */
    private function underrepresentedGenres(): array
    {
        $genres = $this->genreCounts();

        return [
            'threshold' => self::UNDERREPRESENTED_MAX_BOOKS,
            'list' => array_values($genres
                ->filter(fn (array $genre): bool => $genre['books'] <= self::UNDERREPRESENTED_MAX_BOOKS)
                ->take(self::LIMIT)
                ->all()),
            'largest_genre' => $genres->sortBy('genre')->sortByDesc('books')->first(),
        ];
    }

    /** @return Collection<int, array{genre: string, books: int}> */
    private function genreCounts(): Collection
    {
        return DB::table('books')
            ->whereNotNull('genre')
            ->where('genre', '!=', '')
            ->selectRaw('genre, COUNT(*) AS books')
            ->groupBy('genre')
            ->orderBy('books')
            ->orderBy('genre')
            ->get()
            ->map(fn (object $row): array => ['genre' => (string) $row->genre, 'books' => (int) $row->books])
            ->values();
    }

    /** @return array{total: int, list: list<array{title: string, authors: list<string>, waiting_days: int}>} */
    private function stalledWantToRead(): array
    {
        $waiting = Reading::query()
            ->current()
            ->where('status', ReadingStatus::WantToRead->value);

        $today = CarbonImmutable::today();

        return [
            'total' => $waiting->count(),
            'list' => array_values((clone $waiting)
                ->with('book.authors')
                ->orderBy('readings.created_at')
                ->orderBy('readings.id')
                ->limit(self::STALLED_LIMIT)
                ->get()
                ->map(fn (Reading $reading): array => [
                    'title' => $reading->book->title,
                    'authors' => array_values($reading->book->authors->map(fn (Author $author): string => $author->name)->all()),
                    'waiting_days' => $this->wholeDaysSince($reading, $today),
                ])
                ->all()),
        ];
    }

    private function wholeDaysSince(Reading $reading, CarbonImmutable $today): int
    {
        return (int) $reading->created_at?->diffInDays($today);
    }
}

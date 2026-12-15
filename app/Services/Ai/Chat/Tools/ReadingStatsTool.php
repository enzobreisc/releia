<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\ReadingStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\Reading;
use App\Services\Ai\Chat\ToolDefinition;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class ReadingStatsTool implements ChatTool
{
    private const MIN_YEAR = 1900;

    private const MAX_YEAR = 2100;

    private const TOP_AUTHORS_LIMIT = 3;

    private const RATING_PRECISION = 1;

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'reading_stats',
            description: 'Estatísticas da biblioteca: total de livros, livros por status, nota média, autores mais lidos '.
                'e livros terminados em um ano. Cada livro conta uma vez, pela leitura mais recente. '.
                'Dá só totais e contagens por ano: nunca lista livros e não filtra por mês. '.
                'Para listar ou contar livros terminados em um mês, ou com qualquer outro filtro, use search_library. '.
                'Use filtros somente quando o usuário pedir.',
            properties: [
                'year' => ['type' => 'integer', 'minimum' => self::MIN_YEAR, 'maximum' => self::MAX_YEAR, 'description' => 'Ano dos livros terminados. Padrão: o ano atual.'],
            ],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $year = $arguments->integer('year', self::MIN_YEAR, self::MAX_YEAR) ?? CarbonImmutable::today()->year;

        return [
            'books_total' => Book::query()->count(),
            'readings_by_status' => Reading::countByCurrentStatus()->map(fn (int $total): int => (int) $total)->all(),
            'average_rating' => $this->averageRating(),
            'most_read_authors' => $this->mostReadAuthors(),
            'finished_in_year' => $this->finishedInYear($year),
        ];
    }

    private function averageRating(): ?float
    {
        $average = Reading::query()->current()->whereNotNull('rating')->avg('rating');

        return $average === null ? null : round((float) $average, self::RATING_PRECISION);
    }

    /** @return list<array{author: string, books_read: int}> */
    private function mostReadAuthors(): array
    {
        $rows = Author::query()
            ->join('author_book', 'author_book.author_id', '=', 'authors.id')
            ->whereIn('author_book.book_id', $this->finishedReadings()->select('book_id'))
            ->selectRaw('authors.name AS author, COUNT(*) AS books_read')
            ->groupBy('authors.id', 'authors.name')
            ->orderByDesc('books_read')
            ->orderBy('authors.name')
            ->limit(self::TOP_AUTHORS_LIMIT)
            ->toBase()
            ->get();

        return array_values($rows
            ->map(fn (object $row): array => ['author' => (string) $row->author, 'books_read' => (int) $row->books_read])
            ->all());
    }

    /** @return array{year: int, books: int, pages: int, by_month: array<string, int>} */
    private function finishedInYear(int $year): array
    {
        $window = ReadingWindow::year($year);

        return [
            'year' => $year,
            'books' => $this->finishedReadings($window)->count(),
            'pages' => (int) Book::query()->whereIn('id', $this->finishedReadings($window)->select('book_id'))->sum('pages'),
            'by_month' => $this->finishedReadings($window)
                ->selectRaw("strftime('%m', finished_at) AS month, COUNT(*) AS total")
                ->groupBy('month')
                ->orderBy('month')
                ->toBase()
                ->pluck('total', 'month')
                ->map(fn (int $total): int => (int) $total)
                ->all(),
        ];
    }

    /** @return Builder<Reading> */
    private function finishedReadings(?ReadingWindow $window = null): Builder
    {
        $readings = Reading::query()
            ->current()
            ->where('status', ReadingStatus::Read->value);

        return $window === null ? $readings : $window->apply($readings, 'finished_at');
    }
}

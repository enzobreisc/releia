<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\ReadingStatus;
use App\Models\Author;
use App\Models\Reading;
use App\Services\Ai\Chat\ToolDefinition;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class ReadingTimelineTool implements ChatTool
{
    private const MIN_YEAR = 1900;

    private const MAX_YEAR = 2100;

    private const MONTHS_IN_YEAR = 12;

    private const LIST_LIMIT = 30;

    private const INCOMPLETE_LIST_NOTE = 'A lista está incompleta; use os totais.';

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'reading_timeline',
            description: 'Linha do tempo de leituras em um período: livros terminados, começados e abandonados, com totais. '.
                'Filtra por ano e, opcionalmente, por mês. Conta todas as leituras, inclusive releituras que terminaram no período. '.
                'Para listar os livros terminados em um mês, use também search_library. '.
                'Use filtros somente quando o usuário pedir.',
            properties: [
                'year' => ['type' => 'integer', 'minimum' => self::MIN_YEAR, 'maximum' => self::MAX_YEAR, 'description' => 'Ano do período. Padrão: o ano atual.'],
                'month' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MONTHS_IN_YEAR, 'description' => 'Mês do período, de 1 a 12. Sem year, vale o ano atual.'],
            ],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $year = $arguments->integer('year', self::MIN_YEAR, self::MAX_YEAR) ?? CarbonImmutable::today()->year;
        $month = $arguments->integer('month', 1, self::MONTHS_IN_YEAR);
        $window = $month === null ? ReadingWindow::year($year) : ReadingWindow::month($year, $month);

        $sections = [
            'finished' => $this->finishedSection($this->readingsIn($window, 'finished_at', ReadingStatus::Read)),
            'started' => $this->section($this->readingsIn($window, 'started_at'), 'started_at'),
            'abandoned' => $this->section($this->readingsIn($window, 'finished_at', ReadingStatus::Abandoned), 'finished_at'),
        ];

        $result = ['period' => ['year' => $year, 'month' => $month]] + $sections;

        return collect($sections)->contains(fn (array $section): bool => $section['books'] > self::LIST_LIMIT)
            ? $result + ['note' => self::INCOMPLETE_LIST_NOTE]
            : $result;
    }

    /**
     * @param  Builder<Reading>  $readings
     * @return array{books: int, list: list<array{title: string, authors: list<string>, date: ?string}>}
     */
    private function section(Builder $readings, string $dateColumn): array
    {
        return [
            'books' => $readings->count(),
            'list' => array_values($this->listOf($readings, $dateColumn)
                ->map(fn (Reading $reading): array => $this->entry($reading, $dateColumn))
                ->all()),
        ];
    }

    /**
     * @param  Builder<Reading>  $readings
     * @return array{books: int, pages: int, list: list<array<string, mixed>>}
     */
    private function finishedSection(Builder $readings): array
    {
        return [
            'books' => $readings->count(),
            'pages' => (int) $readings->sum('books.pages'),
            'list' => array_values($this->listOf($readings, 'finished_at')
                ->map(fn (Reading $reading): array => [...$this->entry($reading, 'finished_at'), 'rating' => $reading->rating])
                ->all()),
        ];
    }

    /**
     * @param  Builder<Reading>  $readings
     * @return Collection<int, Reading>
     */
    private function listOf(Builder $readings, string $dateColumn): Collection
    {
        return (clone $readings)
            ->with('book.authors')
            ->orderBy("readings.{$dateColumn}")
            ->orderBy('books.title')
            ->orderBy('readings.id')
            ->limit(self::LIST_LIMIT)
            ->get();
    }

    /** @return array{title: string, authors: list<string>, date: ?string} */
    private function entry(Reading $reading, string $dateColumn): array
    {
        return [
            'title' => $reading->book->title,
            'authors' => array_values($reading->book->authors->map(fn (Author $author): string => $author->name)->all()),
            'date' => $reading->{$dateColumn}?->toDateString(),
        ];
    }

    /** @return Builder<Reading> */
    private function readingsIn(ReadingWindow $window, string $dateColumn, ?ReadingStatus $status = null): Builder
    {
        $readings = Reading::query()
            ->join('books', 'books.id', '=', 'readings.book_id')
            ->select('readings.*');

        if ($status !== null) {
            $readings->where('readings.status', $status->value);
        }

        return $window->apply($readings, "readings.{$dateColumn}");
    }
}

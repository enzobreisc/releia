<?php

namespace App\Services\Ai\Chat\Taste;

use App\Enums\ReadingStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\Reading;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class TasteProfileBuilder
{
    private const PACE_MONTHS = 12;

    public function build(): TasteProfile
    {
        $readings = Reading::query()
            ->current()
            ->whereIn('status', [ReadingStatus::Read, ReadingStatus::Abandoned])
            ->with(['book:id,genre', 'book.authors:id,name'])
            ->get();

        return new TasteProfile(
            $this->history(),
            $this->genreStats($readings),
            $this->authorStats($readings),
        );
    }

    private function history(): ReadingHistory
    {
        return new ReadingHistory(
            booksRead: $this->finishedReadings()->count(),
            finishedLast12Months: $this->finishedReadings()
                ->where('finished_at', '>=', CarbonImmutable::today()->subMonths(self::PACE_MONTHS)->toDateString())
                ->count(),
            averageDaysToFinish: $this->averageDaysToFinish(),
            averagePages: $this->averagePages(),
        );
    }

    /**
     * @param  Collection<int, Reading>  $readings
     * @return array<string, TasteStat>
     */
    private function genreStats(Collection $readings): array
    {
        return $readings->reduce(function (array $stats, Reading $reading): array {
            $genre = trim((string) $reading->book->genre);

            return $genre === '' ? $stats : $this->withReading($stats, $genre, $reading);
        }, []);
    }

    /**
     * @param  Collection<int, Reading>  $readings
     * @return array<string, TasteStat>
     */
    private function authorStats(Collection $readings): array
    {
        return $readings->reduce(function (array $stats, Reading $reading): array {
            $authors = $reading->book->authors->unique(fn (Author $author): string => Book::normalizeSearch($author->name));

            foreach ($authors as $author) {
                $stats = $this->withReading($stats, $author->name, $reading);
            }

            return $stats;
        }, []);
    }

    /**
     * @param  array<string, TasteStat>  $stats
     * @return array<string, TasteStat>
     */
    private function withReading(array $stats, string $name, Reading $reading): array
    {
        $key = Book::normalizeSearch($name);
        $stat = $stats[$key] ?? TasteStat::named($name);

        $stats[$key] = $reading->status === ReadingStatus::Read
            ? $stat->withFinishedBook($reading->rating)
            : $stat->withAbandonedBook();

        return $stats;
    }

    private function averageDaysToFinish(): ?int
    {
        $row = $this->finishedReadings()
            ->whereNotNull('started_at')
            ->whereNotNull('finished_at')
            ->selectRaw('AVG(MAX(0, CAST(julianday(finished_at) - julianday(started_at) AS INTEGER))) AS average')
            ->toBase()
            ->first();

        if ($row === null || $row->average === null) {
            return null;
        }

        return (int) round((float) $row->average);
    }

    private function averagePages(): ?int
    {
        $average = Book::query()
            ->whereIn('id', $this->finishedReadings()->select('book_id'))
            ->whereNotNull('pages')
            ->avg('pages');

        return $average === null ? null : (int) round((float) $average);
    }

    /** @return Builder<Reading> */
    private function finishedReadings(): Builder
    {
        return Reading::query()
            ->current()
            ->where('status', ReadingStatus::Read->value);
    }
}

<?php

namespace App\Services;

use App\Enums\ReadingStatus;
use App\Models\Reading;
use App\Models\ReadingSession;
use App\Support\StatsPeriod;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Books are counted by completed reading (read status with an end date in the period),
 * so a reread counts again. Dates are `date` columns that Eloquent may save with a time,
 * which is why the filters use a half-open range (>= start, < next day).
 */
class StatsService
{
    /** The history view compares years, so it needs activity in at least two of them. */
    public const MIN_HISTORY_YEARS = 2;

    public function __construct(private readonly GoalService $goals) {}

    public function period(?int $year): StatsPeriod
    {
        if ($year !== null) {
            return StatsPeriod::year($year);
        }

        return StatsPeriod::history($this->firstActivityDate());
    }

    /**
     * @return list<int>
     */
    public function years(): array
    {
        $first = $this->firstActivityDate()->year;
        $current = CarbonImmutable::today()->year;

        return array_reverse(range(min($first, $current), $current));
    }

    /**
     * Period indicators. Pages per day use the elapsed days; the average per reading day
     * uses only days with a session.
     *
     * @return array{books_read: int, rereads: int, pages_read: int, pages_per_day: float|null, pages_per_reading_day: float|null, reading_days: int, days_per_book: float|null}
     */
    public function indicators(StatsPeriod $period): array
    {
        $sessionPages = $this->sessionPages($period);
        $pages = $sessionPages + $this->fallbackPages($period);

        $daysWithReading = $this->daysWithReading($period);

        return [
            'books_read' => $this->concluded($period)->count(),
            // Rereads are already counted in books_read; this number is shown as a note beside it.
            'rereads' => $this->rereads($period)->count(),
            'pages_read' => $pages,
            'pages_per_day' => $this->ratio($pages, $period->elapsedDays()),
            'pages_per_reading_day' => $this->ratio($sessionPages, $daysWithReading),
            'reading_days' => $daysWithReading,
            'days_per_book' => $this->averageDaysPerBook($period),
        ];
    }

    /**
     * Books and pages for each bucket of the period: a year for the history, a month otherwise.
     * Pages follow the indicators: session pages by their day, plus the pages of books finished
     * without sessions by their finish day. Empty buckets are kept.
     *
     * @return list<array{key: string, books: int, pages: int}>
     */
    public function bucketTotals(StatsPeriod $period): array
    {
        $format = $period->history ? '%Y' : '%Y-%m';
        $books = $this->concluded($period)
            ->selectRaw('strftime(?, readings.finished_at) AS bucket, COUNT(*) AS total', [$format])
            ->groupBy('bucket')
            ->toBase()
            ->pluck('total', 'bucket');

        $pages = $this->sessionPagesByBucket($period, $format);

        foreach ($this->fallbackPagesByBucket($period, $format) as $bucket => $total) {
            $pages[$bucket] = ($pages[$bucket] ?? 0) + $total;
        }

        $keys = $period->history
            ? array_map(fn (int $year) => (string) $year, range($period->start->year, $period->end->year))
            : array_map(fn (int $month) => sprintf('%d-%02d', $period->start->year, $month), range(1, 12));

        return array_map(fn (string $key) => [
            'key' => $key,
            'books' => (int) ($books[$key] ?? 0),
            'pages' => (int) ($pages[$key] ?? 0),
        ], $keys);
    }

    /**
     * Genres by finished-book count, most read first. Ties are sorted alphabetically.
     *
     * @return list<array{label: string, count: int}>
     */
    public function genres(StatsPeriod $period): array
    {
        $rows = $this->concluded($period)
            ->join('books', 'books.id', '=', 'readings.book_id')
            ->whereNotNull('books.genre')
            ->selectRaw('books.genre AS label, COUNT(*) AS total')
            ->groupBy('books.genre')
            ->orderByDesc('total')
            ->orderBy('label')
            ->toBase()
            ->get();

        return $this->labelCounts($rows);
    }

    /** Distinct authors of the finished readings of the period. */
    public function authorTotal(StatsPeriod $period): int
    {
        return (int) $this->concluded($period)
            ->join('books', 'books.id', '=', 'readings.book_id')
            ->join('author_book', 'author_book.book_id', '=', 'books.id')
            ->distinct()
            ->count('author_book.author_id');
    }

    /**
     * The most read authors: every author sharing the top count, alphabetically. A book with two authors counts for both of them.
     *
     * @return list<array{label: string, count: int}>
     */
    public function topAuthors(StatsPeriod $period): array
    {
        $rows = $this->concluded($period)
            ->join('books', 'books.id', '=', 'readings.book_id')
            ->join('author_book', 'author_book.book_id', '=', 'books.id')
            ->join('authors', 'authors.id', '=', 'author_book.author_id')
            ->selectRaw('authors.name AS label, COUNT(*) AS total')
            ->groupBy('authors.id', 'authors.name')
            ->orderByDesc('total')
            ->orderBy('label')
            ->toBase()
            ->get();

        $counts = $this->labelCounts($rows);
        $topCount = $counts[0]['count'] ?? null;

        return array_values(array_filter($counts, fn (array $author) => $author['count'] === $topCount));
    }

    /**
     * @return array{fastest: Reading|null, longest: Reading|null}
     */
    public function extremes(StatsPeriod $period): array
    {
        $fastest = $this->concluded($period)
            ->whereNotNull('readings.started_at')
            ->with('book.authors')
            ->orderByRaw('julianday(readings.finished_at) - julianday(readings.started_at)')
            ->orderBy('readings.id')
            ->first();

        $longest = $this->concluded($period)
            ->join('books', 'books.id', '=', 'readings.book_id')
            ->whereNotNull('books.pages')
            ->select('readings.*')
            ->with('book.authors')
            ->orderByDesc('books.pages')
            ->orderBy('readings.id')
            ->first();

        return ['fastest' => $fastest, 'longest' => $longest];
    }

    /**
     * Month with the most finished books. Ties go to the earlier month.
     *
     * @return array{month: string, count: int}|null
     */
    public function bestMonth(StatsPeriod $period): ?array
    {
        $row = $this->concluded($period)
            ->selectRaw("strftime('%Y-%m', readings.finished_at) AS month, COUNT(*) AS total")
            ->groupBy('month')
            ->orderByDesc('total')
            ->orderBy('month')
            ->toBase()
            ->first();

        return $row === null ? null : ['month' => $row->month, 'count' => (int) $row->total];
    }

    /**
     * Streaks of consecutive days with at least one session. The current streak ends on the
     * last day of the period that has already happened; if today has no reading yet, it still
     * counts until yesterday. The longest run is the first one of its length.
     *
     * @return array{current: int, longest: int, longest_from: string|null, longest_to: string|null}
     */
    public function streaks(StatsPeriod $period): array
    {
        $days = $this->inPeriod(ReadingSession::query(), 'read_on', $period)
            ->distinct()
            ->selectRaw('date(read_on) AS day')
            ->orderBy('day')
            ->toBase()
            ->pluck('day')
            ->all();

        $longest = 0;
        $longestFrom = null;
        $longestTo = null;
        $run = 0;
        $runStart = null;
        $previous = null;

        foreach ($days as $day) {
            $consecutive = $previous !== null && Carbon::parse($previous)->addDay()->toDateString() === $day;
            $runStart = $consecutive ? $runStart : $day;
            $run = $consecutive ? $run + 1 : 1;

            if ($run > $longest) {
                $longest = $run;
                $longestFrom = $runStart;
                $longestTo = $day;
            }

            $previous = $day;
        }

        $sessionDays = array_flip($days);
        $cursor = CarbonImmutable::parse($period->lastDay()->toDateString());

        if (! isset($sessionDays[$cursor->toDateString()])) {
            $cursor = $cursor->subDay();
        }

        $current = 0;

        while (isset($sessionDays[$cursor->toDateString()])) {
            $current++;
            $cursor = $cursor->subDay();
        }

        return [
            'current' => $current,
            'longest' => $longest,
            'longest_from' => $longestFrom,
            'longest_to' => $longestTo,
        ];
    }

    /**
     * Pages per day for each day of the period, with its color level (0 = no reading).
     *
     * Only sessions have a date, so pages of books without sessions stay out of the calendar.
     *
     * @return list<array{date: string, pages: int, level: int}>
     */
    public function heatmap(StatsPeriod $period): array
    {
        $pages = $this->inPeriod(ReadingSession::query(), 'read_on', $period)
            ->selectRaw('date(read_on) AS day, SUM(MAX(page_to - page_from + 1, 0)) AS total')
            ->groupBy('day')
            ->toBase()
            ->pluck('total', 'day');

        $days = [];

        foreach (CarbonPeriod::create($period->start, $period->end) as $day) {
            $count = (int) ($pages[$day->toDateString()] ?? 0);

            $days[] = [
                'date' => $day->toDateString(),
                'pages' => $count,
                'level' => self::heatLevel($count),
            ];
        }

        return $days;
    }

    /**
     * Heatmap level for a day, by pages read. Thresholds: 1-20 (level 1), 21-40 (2),
     * 41-70 (3), 71 or more (4). A typical reading day falls between 20 and 40 pages;
     * 71 or more is a long session.
     */
    public static function heatLevel(int $pages): int
    {
        return match (true) {
            $pages >= 71 => 4,
            $pages >= 41 => 3,
            $pages >= 21 => 2,
            $pages >= 1 => 1,
            default => 0,
        };
    }

    /**
     * Linear projection for the year: finished books ÷ elapsed days × days in the year.
     * Only available for the current year; other years and the history return null.
     *
     * @return array{projection: int, goal: int|null, books: int}|null
     */
    public function forecast(StatsPeriod $period): ?array
    {
        if ($period->history || $period->start->year !== CarbonImmutable::today()->year) {
            return null;
        }

        $books = $this->concluded($period)->count();

        return [
            'projection' => (int) round($books / $period->elapsedDays() * $period->daysInYear()),
            'goal' => $this->goals->yearly(),
            'books' => $books,
        ];
    }

    /**
     * Best readings of the period by rating. Ties go to more pages, then the most recent.
     *
     * @return Collection<int, Reading>
     */
    public function topRated(StatsPeriod $period, int $limit = 5): Collection
    {
        return $this->concluded($period)
            ->whereNotNull('readings.rating')
            ->join('books', 'books.id', '=', 'readings.book_id')
            ->select('readings.*')
            ->with('book.authors')
            ->orderByDesc('readings.rating')
            ->orderByDesc('books.pages')
            ->orderByDesc('readings.finished_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @return array{indicators: array<string, mixed>, genre: array{label: string, count: int}|null, extremes: array{fastest: Reading|null, longest: Reading|null}, best_month: array{month: string, count: int}|null, streak: array{current: int, longest: int, longest_from: string|null, longest_to: string|null}, top: Collection<int, Reading>, rereads: list<string>}
     */
    public function wrapped(int $year): array
    {
        $period = StatsPeriod::year($year);

        return [
            'indicators' => $this->indicators($period),
            'genre' => $this->genres($period)[0] ?? null,
            'extremes' => $this->extremes($period),
            'best_month' => $this->bestMonth($period),
            'streak' => $this->streaks($period),
            'top' => $this->topRated($period),
            'rereads' => array_values($this->rereads($period)->with('book')->orderBy('finished_at')->get()
                ->map(fn (Reading $reading) => $reading->book->title)->all()),
        ];
    }

    /**
     * Rereads finished in the period: readings that have an older reading of the same book.
     *
     * @return Builder<Reading>
     */
    public function rereads(StatsPeriod $period): Builder
    {
        return $this->concluded($period)->whereExists(fn ($query) => $query
            ->selectRaw('1')
            ->from('readings AS earlier')
            ->whereColumn('earlier.book_id', 'readings.book_id')
            ->whereColumn('earlier.id', '<', 'readings.id'));
    }

    /**
     * @return Builder<Reading>
     */
    public function concluded(StatsPeriod $period): Builder
    {
        return $this->inPeriod(
            Reading::query()->where('readings.status', ReadingStatus::Read->value),
            'readings.finished_at',
            $period,
        );
    }

    /**
     * @return array<string, int>
     */
    private function sessionPagesByBucket(StatsPeriod $period, string $format): array
    {
        return $this->inPeriod(ReadingSession::query(), 'read_on', $period)
            ->selectRaw('strftime(?, read_on) AS bucket, SUM(MAX(page_to - page_from + 1, 0)) AS total', [$format])
            ->groupBy('bucket')
            ->toBase()
            ->pluck('total', 'bucket')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function fallbackPagesByBucket(StatsPeriod $period, string $format): array
    {
        return $this->concluded($period)
            ->whereDoesntHave('sessions')
            ->join('books', 'books.id', '=', 'readings.book_id')
            ->selectRaw('strftime(?, readings.finished_at) AS bucket, SUM(books.pages) AS total', [$format])
            ->groupBy('bucket')
            ->toBase()
            ->pluck('total', 'bucket')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    private function sessionPages(StatsPeriod $period): int
    {
        return (int) $this->inPeriod(ReadingSession::query(), 'read_on', $period)
            ->selectRaw('COALESCE(SUM(MAX(page_to - page_from + 1, 0)), 0) AS total')
            ->toBase()
            ->value('total');
    }

    /**
     * Books finished in the period with no session have no progress record, so their
     * total page count is used instead.
     */
    private function fallbackPages(StatsPeriod $period): int
    {
        return (int) $this->concluded($period)
            ->whereDoesntHave('sessions')
            ->join('books', 'books.id', '=', 'readings.book_id')
            ->sum('books.pages');
    }

    private function daysWithReading(StatsPeriod $period): int
    {
        return (int) $this->inPeriod(ReadingSession::query(), 'read_on', $period)
            ->selectRaw('COUNT(DISTINCT date(read_on)) AS total')
            ->toBase()
            ->value('total');
    }

    private function averageDaysPerBook(StatsPeriod $period): ?float
    {
        $average = $this->concluded($period)
            ->whereNotNull('readings.started_at')
            ->selectRaw('AVG(julianday(readings.finished_at) - julianday(readings.started_at) + 1) AS total')
            ->toBase()
            ->value('total');

        return $average === null ? null : round((float) $average, 1);
    }

    /**
     * @param  Collection<int, \stdClass>  $rows
     * @return list<array{label: string, count: int}>
     */
    private function labelCounts(Collection $rows): array
    {
        return array_values($rows
            ->map(fn (\stdClass $row) => ['label' => (string) $row->label, 'count' => (int) $row->total])
            ->all());
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function inPeriod(Builder $query, string $column, StatsPeriod $period): Builder
    {
        return $query
            ->where($column, '>=', $period->start->toDateString())
            ->where($column, '<', $period->end->addDay()->toDateString());
    }

    private function ratio(int $total, int $days): ?float
    {
        return $days > 0 ? round($total / $days, 1) : null;
    }

    private function firstActivityDate(): CarbonImmutable
    {
        $dates = array_filter([
            Reading::query()->min('started_at'),
            Reading::query()->min('finished_at'),
            ReadingSession::query()->min('read_on'),
        ]);

        return $dates === []
            ? CarbonImmutable::today()
            : CarbonImmutable::parse(min($dates))->startOfDay();
    }
}

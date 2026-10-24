<?php

namespace App\Services;

use App\Enums\DayPart;
use App\Models\ReadingSession;
use App\Support\StatsPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Patterns in how you read: the weekday you read the most, the part of the day
 * you read fastest and the authors that go fastest and slowest. Each insight
 * needs a minimum of data and is null without it, so no conclusion comes from
 * two sessions.
 */
class PaceInsights
{
    private const MIN_READING_DAYS = 4;

    private const MIN_DAYS_PER_WEEKDAY = 2;

    private const MIN_SESSIONS_PER_DAY_PART = 3;

    /** Below this gap, "faster in the evening" is noise. */
    private const MIN_DIFFERENCE_PERCENT = 5;

    private const MIN_MINUTES_PER_AUTHOR = 60;

    private const MINUTES_PER_HOUR = 60;

    /**
     * Weekday with the most pages on average, among the days you read.
     *
     * @return array{weekday: int, pages: float}|null ISO weekday, 1 = Monday
     */
    public function bestWeekday(StatsPeriod $period): ?array
    {
        $pagesByDay = $this->sessionsIn($period)
            ->selectRaw('date(read_on) as day, sum(page_to - page_from + 1) as pages')
            ->groupBy('day')
            ->pluck('pages', 'day');

        if ($pagesByDay->count() < self::MIN_READING_DAYS) {
            return null;
        }

        $best = $pagesByDay
            ->groupBy(fn (int|string $pages, string $day) => CarbonImmutable::parse($day)->dayOfWeekIso, preserveKeys: true)
            ->filter(fn (Collection $days) => $days->count() >= self::MIN_DAYS_PER_WEEKDAY)
            ->map(fn (Collection $days) => (float) $days->avg())
            ->sortDesc();

        if ($best->isEmpty()) {
            return null;
        }

        return ['weekday' => (int) $best->keys()->first(), 'pages' => round((float) $best->first(), 1)];
    }

    /**
     * Part of the day with the fastest pace, compared with your overall pace.
     * Only timed sessions logged on the day they were read count, because the
     * start is derived from when the session was saved minus its minutes.
     *
     * @return array{part: DayPart, pages_per_hour: int, difference_percent: int}|null
     */
    public function fastestDayPart(StatsPeriod $period): ?array
    {
        $sessions = $this->sessionsIn($period)
            ->where('minutes', '>', 0)
            ->whereRaw('date(created_at) = date(read_on)')
            ->get(['created_at', 'minutes', 'page_from', 'page_to']);

        $parts = $sessions
            ->groupBy(fn (\stdClass $session) => DayPart::fromHour(
                CarbonImmutable::parse($session->created_at)->subMinutes((int) $session->minutes)->hour,
            )->value)
            ->filter(fn (Collection $partSessions) => $partSessions->count() >= self::MIN_SESSIONS_PER_DAY_PART)
            ->map(fn (Collection $partSessions) => $this->pagesPerHour($partSessions))
            ->sortDesc();

        if ($parts->count() < 2) {
            return null;
        }

        $fastest = (float) $parts->first();
        $difference = (int) round(($fastest / $this->pagesPerHour($sessions) - 1) * 100);

        if ($difference < self::MIN_DIFFERENCE_PERCENT) {
            return null;
        }

        return [
            'part' => DayPart::from((string) $parts->keys()->first()),
            'pages_per_hour' => (int) round($fastest),
            'difference_percent' => $difference,
        ];
    }

    /**
     * Authors read the fastest and the slowest, in pages per hour of timed sessions.
     *
     * @return array{fastest: array{name: string, pages_per_hour: int}, slowest: array{name: string, pages_per_hour: int}}|null
     */
    public function authorPaces(StatsPeriod $period): ?array
    {
        $authors = $this->sessionsIn($period)
            ->join('readings', 'readings.id', '=', 'reading_sessions.reading_id')
            ->join('author_book', 'author_book.book_id', '=', 'readings.book_id')
            ->join('authors', 'authors.id', '=', 'author_book.author_id')
            ->where('reading_sessions.minutes', '>', 0)
            ->groupBy('authors.id', 'authors.name')
            ->havingRaw('sum(reading_sessions.minutes) >= ?', [self::MIN_MINUTES_PER_AUTHOR])
            ->selectRaw(
                'authors.name as name, cast(sum(reading_sessions.page_to - reading_sessions.page_from + 1) as real) * ? / sum(reading_sessions.minutes) as pages_per_hour',
                [self::MINUTES_PER_HOUR],
            )
            ->orderByDesc('pages_per_hour')
            ->get();

        if ($authors->count() < 2) {
            return null;
        }

        $toPace = fn (\stdClass $author) => ['name' => (string) $author->name, 'pages_per_hour' => (int) round((float) $author->pages_per_hour)];

        return ['fastest' => $toPace($authors->first()), 'slowest' => $toPace($authors->last())];
    }

    /** @param  Collection<int, \stdClass>  $sessions */
    private function pagesPerHour(Collection $sessions): float
    {
        $pages = $sessions->sum(fn (\stdClass $session) => $session->page_to - $session->page_from + 1);

        return $pages * self::MINUTES_PER_HOUR / $sessions->sum('minutes');
    }

    private function sessionsIn(StatsPeriod $period): Builder
    {
        return DB::table((new ReadingSession)->getTable())
            ->where('reading_sessions.read_on', '>=', $period->start->toDateString())
            ->where('reading_sessions.read_on', '<', $period->end->addDay()->toDateString());
    }
}

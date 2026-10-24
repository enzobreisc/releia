<?php

namespace App\Http\Controllers;

use App\Http\Presenters\StatsPresenter;
use App\Services\PaceInsights;
use App\Services\StatsService;
use App\Support\DateLabel;
use App\Support\StatsPeriod;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatsController extends Controller
{
    public function __construct(
        private readonly StatsService $stats,
        private readonly PaceInsights $insights,
    ) {}

    /** Statistics for one year (?year=2026) or the whole history (?year=all). */
    public function index(Request $request): Response
    {
        $years = $this->stats->years();
        $requested = $request->string('year')->toString();
        $history = $requested === 'all';
        $year = in_array((int) $requested, $years, true) ? (int) $requested : $years[0];

        $period = $history ? $this->stats->period(null) : StatsPeriod::year($year);

        return Inertia::render('stats', [
            'selected' => $history ? 'all' : (string) $year,
            'years' => $years,
            'indicators' => $this->stats->indicators($period),
            'monthly' => array_map(fn (array $bucket) => [
                'label' => StatsPresenter::bucketLabel($bucket['key'], $history),
                'count' => $bucket['count'],
            ], $this->stats->booksPerBucket($period)),
            'genres' => $this->stats->genres($period),
            'authors' => $this->stats->authors($period),
            'extremes' => $this->extremes($period),
            'best_month' => $this->bestMonth($period),
            'streak' => $this->stats->streaks($period),
            // In the history view the calendar shows the last 365 days.
            'calendar' => $this->stats->heatmap($history ? StatsPeriod::lastDays(365) : $period),
            'forecast' => $this->stats->forecast($period),
            'insights' => $this->insights($period),
        ]);
    }

    /** @return array<string, array<string, mixed>|null> */
    private function insights(StatsPeriod $period): array
    {
        $weekday = $this->insights->bestWeekday($period);
        $dayPart = $this->insights->fastestDayPart($period);

        return [
            'weekday' => $weekday === null ? null : [
                'label' => DateLabel::weekdayName($weekday['weekday']),
                'pages' => $weekday['pages'],
            ],
            'day_part' => $dayPart === null ? null : [
                'label' => $dayPart['part']->label(),
                'pages_per_hour' => $dayPart['pages_per_hour'],
                'difference_percent' => $dayPart['difference_percent'],
            ],
            'authors' => $this->insights->authorPaces($period),
        ];
    }

    /** @return array{fastest: array<string, mixed>|null, longest: array<string, mixed>|null} */
    private function extremes(StatsPeriod $period): array
    {
        $extremes = $this->stats->extremes($period);

        return [
            'fastest' => StatsPresenter::reading($extremes['fastest']),
            'longest' => StatsPresenter::reading($extremes['longest']),
        ];
    }

    /** @return array{label: string, count: int}|null */
    private function bestMonth(StatsPeriod $period): ?array
    {
        $best = $this->stats->bestMonth($period);

        return $best === null ? null : [
            'label' => StatsPresenter::monthName($best['month']),
            'count' => $best['count'],
        ];
    }
}

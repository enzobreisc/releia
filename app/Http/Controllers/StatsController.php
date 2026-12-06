<?php

namespace App\Http\Controllers;

use App\Http\Presenters\StatsPresenter;
use App\Services\StatsService;
use App\Support\StatsPeriod;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatsController extends Controller
{
    public function __construct(private readonly StatsService $stats) {}

    public function index(Request $request): Response
    {
        $years = $this->stats->years();
        $requested = $request->string('year')->toString();
        $history = $requested === 'all' && count($years) >= StatsService::MIN_HISTORY_YEARS;
        $year = in_array((int) $requested, $years, true) ? (int) $requested : $years[0];

        $period = $history ? $this->stats->period(null) : StatsPeriod::year($year);

        return Inertia::render('stats', [
            'selected' => $history ? 'all' : (string) $year,
            'years' => $years,
            'indicators' => $this->stats->indicators($period),
            'monthly' => array_map(fn (array $bucket) => [
                'label' => StatsPresenter::bucketLabel($bucket['key'], $history),
                'name' => StatsPresenter::bucketName($bucket['key'], $history),
                'books' => $bucket['books'],
                'pages' => $bucket['pages'],
            ], $this->stats->bucketTotals($period)),
            'genres' => $this->stats->genres($period),
            'authors' => [
                'total' => $this->stats->authorTotal($period),
                'leaders' => $this->stats->topAuthors($period),
            ],
            'extremes' => $this->extremes($period),
            'streak' => $this->stats->streaks($period),
            'calendar' => $this->stats->heatmap($history ? StatsPeriod::lastDays(365) : $period),
            'forecast' => $this->stats->forecast($period),
        ]);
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
}

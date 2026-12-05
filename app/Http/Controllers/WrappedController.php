<?php

namespace App\Http\Controllers;

use App\Http\Presenters\StatsPresenter;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WrappedController extends Controller
{
    public function __construct(private readonly StatsService $stats) {}

    public function show(Request $request): Response
    {
        $years = $this->stats->years();
        $requested = (int) $request->input('year');
        $year = in_array($requested, $years, true) ? $requested : $years[0];

        $wrapped = $this->stats->wrapped($year);
        $best = $wrapped['best_month'];
        $streak = $wrapped['streak'];

        return Inertia::render('wrapped', [
            'year' => $year,
            'years' => $years,
            'summary' => [
                'books_read' => $wrapped['indicators']['books_read'],
                'pages_read' => $wrapped['indicators']['pages_read'],
                'pages_per_day' => $wrapped['indicators']['pages_per_day'],
            ],
            'genre' => $wrapped['genre'],
            'fastest' => StatsPresenter::reading($wrapped['extremes']['fastest']),
            'longest' => StatsPresenter::reading($wrapped['extremes']['longest']),
            'best_month' => $best === null ? null : [
                'label' => StatsPresenter::monthName($best['month']),
                'count' => $best['count'],
            ],
            'streak' => [
                'length' => $streak['longest'],
                'from' => $streak['longest_from'],
                'to' => $streak['longest_to'],
            ],
            'top' => $wrapped['top']->map(fn ($reading) => StatsPresenter::reading($reading))->values(),
            'rereads' => $wrapped['rereads'],
        ]);
    }
}

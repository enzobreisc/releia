<?php

namespace App\Http\Controllers;

use App\Http\Presenters\LiveSessionPresenter;
use App\Http\Presenters\RecommendationPresenter;
use App\Services\DashboardService;
use App\Services\LibraryService;
use App\Services\ProfileService;
use App\Services\ReadingActivity;
use App\Services\ReadingTimer;
use App\Services\RecommendationService;
use App\Services\StatsService;
use App\Support\StatsPeriod;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(
        DashboardService $dashboard,
        ReadingActivity $activity,
        ReadingTimer $timer,
        RecommendationService $suggestions,
        ProfileService $profile,
        StatsService $stats,
        LibraryService $library,
    ): Response {
        $today = Carbon::today();
        $yearPeriod = StatsPeriod::year($today->year);
        $yearIndicators = $stats->indicators($yearPeriod);

        return Inertia::render('home', [
            'reader_name' => $profile->reader()['name'],
            'is_library_empty' => $library->isEmpty(),
            'reading' => $dashboard->homeReadings(),
            'goal' => $dashboard->yearGoal($today),
            'today' => [
                'pages' => $activity->pagesOn($today),
                'average' => $activity->averagePagesPerReadingDay(),
                'goal' => $dashboard->dailyGoal(),
                'streak' => $dashboard->streak($today),
            ],
            'live_session' => LiveSessionPresenter::summary($timer),
            'queue' => $dashboard->queuePreview(),
            'calendar' => $stats->heatmap($yearPeriod),
            'calendar_summary' => [
                'reading_days' => $yearIndicators['reading_days'],
                'pages' => $yearIndicators['pages_read'],
            ],
            // Picked once a day from the new suggestions, so the page never waits on the network.
            'suggestion' => function () use ($suggestions) {
                $pick = $suggestions->today()?->load('basedOn');

                return $pick === null ? null : RecommendationPresenter::card($pick);
            },
        ]);
    }
}

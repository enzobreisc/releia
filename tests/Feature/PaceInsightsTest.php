<?php

use App\Enums\DayPart;
use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\Reading;
use App\Models\ReadingSession;
use App\Services\PaceInsights;
use App\Support\StatsPeriod;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2026-10-24 12:00:00');
});

function insightsReading(string $author = 'Machado de Assis'): Reading
{
    return Book::factory()
        ->withAuthors([$author])
        ->onShelf(ReadingStatus::Reading)
        ->create(['pages' => 900])
        ->currentReading;
}

/** A session saved at $savedAt, read during the $minutes before it. */
function timedSession(Reading $reading, string $savedAt, int $pages, ?int $minutes): ReadingSession
{
    $session = $reading->sessions()->create([
        'read_on' => Carbon::parse($savedAt)->toDateString(),
        'page_from' => 1,
        'page_to' => $pages,
        'minutes' => $minutes,
    ]);
    $session->forceFill(['created_at' => $savedAt])->save();

    return $session;
}

test('best weekday is the one with the most pages per reading day', function () {
    $reading = insightsReading();

    // Sundays (Oct 4 and 11): 50 pages; Mondays (Oct 5 and 12): 10 pages.
    foreach (['2026-10-04', '2026-10-11'] as $sunday) {
        timedSession($reading, "{$sunday} 20:00:00", 50, null);
    }
    foreach (['2026-10-05', '2026-10-12'] as $monday) {
        timedSession($reading, "{$monday} 20:00:00", 10, null);
    }

    expect(app(PaceInsights::class)->bestWeekday(StatsPeriod::year(2026)))
        ->toBe(['weekday' => 7, 'pages' => 50.0]);
});

test('best weekday needs a few reading days before drawing a conclusion', function () {
    timedSession(insightsReading(), '2026-10-04 20:00:00', 50, null);

    expect(app(PaceInsights::class)->bestWeekday(StatsPeriod::year(2026)))->toBeNull();
});

test('fastest part of the day compares timed sessions by when they started', function () {
    $reading = insightsReading();

    // Evening: 40 pages in 60 min; morning: 20 pages in 60 min. Overall: 30 pp/h.
    foreach (range(1, 3) as $day) {
        timedSession($reading, sprintf('2026-10-%02d 21:30:00', $day), 40, 60);
        timedSession($reading, sprintf('2026-10-%02d 09:30:00', $day), 20, 60);
    }

    expect(app(PaceInsights::class)->fastestDayPart(StatsPeriod::year(2026)))->toBe([
        'part' => DayPart::Evening,
        'pages_per_hour' => 40,
        'difference_percent' => 33,
    ]);
});

test('sessions logged on a later day do not count for the part of the day', function () {
    $reading = insightsReading();

    foreach (range(1, 3) as $day) {
        timedSession($reading, sprintf('2026-10-%02d 09:30:00', $day), 20, 60);
        $late = timedSession($reading, sprintf('2026-10-%02d 21:30:00', $day), 40, 60);
        $late->update(['read_on' => sprintf('2026-09-%02d', $day)]);
    }

    expect(app(PaceInsights::class)->fastestDayPart(StatsPeriod::year(2026)))->toBeNull();
});

test('author paces show the fastest and the slowest author read with the timer', function () {
    timedSession(insightsReading('Franz Kafka'), '2026-10-01 20:00:00', 60, 60);
    timedSession(insightsReading('Aristóteles'), '2026-10-02 20:00:00', 15, 90);
    timedSession(insightsReading('Epicteto'), '2026-10-03 20:00:00', 30, 30);

    expect(app(PaceInsights::class)->authorPaces(StatsPeriod::year(2026)))->toBe([
        'fastest' => ['name' => 'Franz Kafka', 'pages_per_hour' => 60],
        'slowest' => ['name' => 'Aristóteles', 'pages_per_hour' => 10],
    ]);
});

test('stats page sends the insights with translated labels', function () {
    $reading = insightsReading();

    foreach (range(1, 3) as $day) {
        timedSession($reading, sprintf('2026-10-%02d 21:30:00', $day), 40, 60);
        timedSession($reading, sprintf('2026-10-%02d 09:30:00', $day), 20, 60);
    }

    $this->get(route('stats.index', ['year' => 2026]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('insights.day_part.label', 'à noite')
            ->where('insights.day_part.difference_percent', 33)
            ->where('insights.authors', null));
});

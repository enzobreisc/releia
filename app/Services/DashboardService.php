<?php

namespace App\Services;

use App\Enums\ReadingStatus;
use App\Http\Presenters\BookPresenter;
use App\Http\Presenters\ReadingPresenter;
use App\Models\QueueItem;
use App\Models\Reading;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardService
{
    private const QUEUE_PREVIEW_LIMIT = 3;

    public function __construct(
        private readonly ReadingService $readings,
        private readonly ReadingActivity $activity,
    ) {}

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function readingNow(): Collection
    {
        return $this->readingsInProgress()
            ->get()
            ->map(fn (Reading $reading) => ReadingPresenter::summary($reading, $this->readings))
            ->values();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function sidebarCard(Carbon $today): ?array
    {
        $reading = $this->readingsInProgress()->first();

        if ($reading === null) {
            return null;
        }

        return [
            ...ReadingPresenter::summary($reading, $this->readings),
            'week' => $this->activity->lastWeekLevels($today),
            'streak' => $this->streak($today),
        ];
    }

    public function streak(Carbon $today): int
    {
        return ReadingActivity::streak($this->activity->daysWithSessions(), $today)['current'];
    }

    /**
     * Yearly goal and linear projection: finished books ÷ days passed × days in the year.
     * Rereads count as finished books.
     *
     * @return array{year: int, goal: int|null, finished: int, projected: int}
     */
    public function yearGoal(Carbon $today): array
    {
        $year = $today->year;
        $finished = Reading::query()
            ->where('status', ReadingStatus::Read)
            ->whereYear('finished_at', $year)
            ->count();

        $daysPassed = $today->dayOfYear;
        $daysInYear = $today->copy()->endOfYear()->dayOfYear;

        $goal = Setting::get('yearly_goal');

        return [
            'year' => $year,
            'goal' => is_int($goal) ? $goal : null,
            'finished' => $finished,
            'projected' => (int) round($finished / $daysPassed * $daysInYear),
        ];
    }

    public function dailyGoal(): ?int
    {
        $goal = Setting::get('daily_goal');

        return is_int($goal) ? $goal : null;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function homeReadings(): Collection
    {
        return $this->readingsInProgress()
            ->get()
            ->map(fn (Reading $reading) => $this->homeReading($reading))
            ->values();
    }

    /**
     * @return list<array{book_id: int, title: string, authors: string, cover_url: string|null, pages: int|null}>
     */
    public function queuePreview(): array
    {
        return array_values(QueueItem::query()
            ->with('book.authors')
            ->orderBy('position')
            ->limit(self::QUEUE_PREVIEW_LIMIT)
            ->get()
            ->map(fn (QueueItem $item) => [
                'book_id' => $item->book_id,
                'title' => $item->book->title,
                'authors' => $item->book->authors->pluck('name')->implode(', '),
                'cover_url' => BookPresenter::coverUrl($item->book),
                'pages' => $item->book->pages,
            ])
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function homeReading(Reading $reading): array
    {
        return [
            ...ReadingPresenter::summary($reading, $this->readings),
            ...$this->historyAndPrevious($reading),
        ];
    }

    /**
     * The reading's place in the book's history, and the last earlier reading that was finished.
     *
     * @return array{history: array<string, mixed>, previous: array<string, mixed>|null}
     */
    private function historyAndPrevious(Reading $reading): array
    {
        $readings = $reading->book->readings()->with('sessions')->orderBy('id')->get();
        $histories = ReadingPresenter::histories($readings, $reading->book->pages);
        $earlier = $readings->takeWhile(fn (Reading $item) => ! $item->is($reading));
        $previousIndex = $earlier
            ->filter(fn (Reading $item) => $item->status === ReadingStatus::Read)
            ->keys()
            ->last();

        return [
            'history' => $histories[$earlier->count()],
            'previous' => $previousIndex === null ? null : $histories[$previousIndex],
        ];
    }

    /**
     * Ordered by the latest logged session, so a book just added to the shelf
     * does not take the place of the one actually being read.
     *
     * @return Builder<Reading>
     */
    private function readingsInProgress(): Builder
    {
        return Reading::query()
            ->current()
            ->where('status', ReadingStatus::Reading)
            ->with('book.authors')
            ->withMax('sessions', 'id')
            ->orderByRaw('sessions_max_id is null')
            ->orderByDesc('sessions_max_id')
            ->latest('id');
    }
}

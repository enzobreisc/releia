<?php

namespace App\Http\Controllers;

use App\Enums\ReadingStatus;
use App\Http\Presenters\ReadingPresenter;
use App\Http\Requests\QuickLogRequest;
use App\Models\Book;
use App\Models\QueueItem;
use App\Models\ReadingSession;
use App\Native\MenuBarTimer;
use App\Native\QuickLog;
use App\Services\DashboardService;
use App\Services\ReadingActivity;
use App\Services\ReadingService;
use App\Services\ReadingTimer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The day's reading in the menu bar window: pick the book, time the session
 * and log the page where it stopped.
 */
class QuickLogController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboard,
        private readonly ReadingService $readings,
        private readonly ReadingTimer $timer,
        private readonly MenuBarTimer $menuBarTimer,
    ) {}

    public function show(Request $request, ReadingActivity $activity): Response
    {
        $today = Carbon::today();
        $timer = $this->timer->current();

        return Inertia::render('quick-log', [
            'readings' => $this->dashboard->readingNow(),
            // "Want to read" books, so one can be started from here.
            'available' => Book::query()
                ->whereHas('currentReading', fn ($query) => $query->where('status', ReadingStatus::WantToRead->value))
                ->orderByRaw('title COLLATE NOCASE')
                ->get(['id', 'title'])
                ->map(fn (Book $book) => ['id' => $book->id, 'title' => $book->title])
                ->values(),
            'timer' => $timer === null ? null : [
                'book_id' => $timer['book_id'],
                'start_page' => $timer['start_page'],
                'elapsed' => $this->timer->elapsedSeconds($timer),
                'paused' => $timer['paused_at'] !== null,
            ],
            'week' => $activity->lastWeekLevels($today),
            'streak' => $this->dashboard->streak($today),
            'shortcut' => QuickLog::shortcut(),
            // Summary of the session just saved (flashed once).
            'saved' => $request->session()->get('quick_log_saved'),
        ]);
    }

    /** Logging without the timer: final page and typed minutes. */
    public function store(QuickLogRequest $request): RedirectResponse
    {
        $book = Book::query()->findOrFail($request->integer('book_id'));

        $session = $this->readings->registerSession(
            $this->readings->readingFor($book),
            $request->integer('page_to'),
            $request->integer('minutes') ?: null,
            Carbon::today(),
        );

        $this->flashSaved($request, $session);

        return to_route('quick-log');
    }

    /** Starts the timer on a book, from the page you are on. */
    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'start_page' => ['required', 'integer', 'between:0,20000'],
        ]);

        $this->timer->start(Book::query()->whereKey($data['book_id'])->firstOrFail(), (int) $data['start_page']);
        $this->menuBarTimer->refresh();

        return to_route('quick-log');
    }

    public function pause(): RedirectResponse
    {
        $this->timer->pause();
        $this->menuBarTimer->refresh();

        return to_route('quick-log');
    }

    public function resume(): RedirectResponse
    {
        $this->timer->resume();
        $this->menuBarTimer->refresh();

        return to_route('quick-log');
    }

    /** Stops the timer and saves the session with the final page. */
    public function finish(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'page_to' => ['required', 'integer', 'between:1,20000'],
        ]);

        $session = $this->timer->finish((int) $data['page_to']);
        $this->menuBarTimer->refresh();

        if ($session !== null) {
            $this->flashSaved($request, $session);
        }

        return to_route('quick-log');
    }

    /**
     * Summary for the "done" screen. When the session reached the last page the book
     * is finished right here (dated today) and the screen offers a rating and the next in the queue.
     */
    private function flashSaved(Request $request, ReadingSession $session): void
    {
        $reading = $session->reading;
        $book = $reading->book;
        $finished = $book->pages !== null && $session->page_to >= $book->pages;

        if ($finished) {
            $this->readings->finish($reading, Carbon::today());
        }

        $next = $finished ? QueueItem::query()->with('book')->orderBy('position')->first()?->book : null;

        $request->session()->flash('quick_log_saved', [
            ...ReadingPresenter::session($session),
            'title' => $book->title,
            'book_id' => $book->id,
            'streak' => $this->dashboard->streak(Carbon::today()),
            'finished' => $finished,
            'days' => $finished && $reading->started_at !== null && $reading->finished_at !== null ? (int) $reading->started_at->diffInDays($reading->finished_at) + 1 : null,
            'next' => $next === null ? null : ['id' => $next->id, 'title' => $next->title],
        ]);
    }

    public function discard(): RedirectResponse
    {
        $this->timer->discard();
        $this->menuBarTimer->refresh();

        return to_route('quick-log');
    }

    /** Moves a book from "want to read" to "reading", so it shows up in the day's reading. */
    public function startBook(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
        ]);

        $book = Book::query()->whereKey($data['book_id'])->firstOrFail();
        $this->readings->changeStatus($this->readings->readingFor($book), ReadingStatus::Reading);

        return to_route('quick-log');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Presenters\BookPresenter;
use App\Http\Requests\PinBookRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Book;
use App\Services\GoalService;
use App\Services\ProfileService;
use App\Services\StatsService;
use App\Services\UndoService;
use App\Support\StatsPeriod;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profile,
        private readonly StatsService $stats,
        private readonly GoalService $goals,
    ) {}

    public function show(Request $request): Response
    {
        $history = $this->stats->period(null);
        $indicators = $this->stats->indicators($history);
        $years = $this->stats->years();
        $year = in_array($request->integer('year'), $years, true) ? $request->integer('year') : $years[0];
        $yearPeriod = StatsPeriod::year($year);

        return Inertia::render('profile', [
            'reader' => $this->profile->reader(),
            'since' => $history->start->format('Y-m'),
            'totals' => [
                'books_read' => $indicators['books_read'],
                'pages_read' => $indicators['pages_read'],
                'longest_streak' => $this->stats->streaks($history)['longest'],
            ],
            'pinned' => $this->profile->pinned()->map(fn (Book $book) => BookPresenter::card($book)),
            'pin_options' => Book::query()
                ->whereNotIn('id', $this->profile->pinnedIds())
                ->orderByRaw('title COLLATE NOCASE')
                ->get(['id', 'title'])
                ->map(fn (Book $book) => ['id' => $book->id, 'title' => $book->title]),
            'pin_limit' => ProfileService::MAX_PINS,
            'year' => $year,
            'years' => $years,
            'year_books' => $this->profile->finishedIn($year)
                ->map(fn (Book $book) => [...BookPresenter::spine($book), 'is_lying_down' => false]),
            'year_goal' => $year === now()->year ? $this->goals->yearly() : null,
            'calendar' => $this->stats->heatmap($yearPeriod),
            'year_summary' => [
                'reading_days' => $this->stats->indicators($yearPeriod)['reading_days'],
                'longest_streak' => $this->stats->streaks($yearPeriod)['longest'],
            ],
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->profile->updateReader($data['name'] ?? null, $data['bio'] ?? null);

        Toast::success(__('Perfil salvo'));

        return back();
    }

    public function pin(PinBookRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $book = Book::query()->whereKey($data['book_id'])->firstOrFail();

        if (! $this->profile->pin($book)) {
            return back()->withErrors(['book_id' => __('Você pode fixar até :max livros.', ['max' => ProfileService::MAX_PINS])]);
        }

        Toast::success(__('Fixado no perfil'), $book->title);

        return back();
    }

    public function unpin(Book $book, UndoService $undo): RedirectResponse
    {
        $snapshot = $undo->capture([UndoService::scope('settings', ['key' => ProfileService::PINS_SETTING], 'key')]);
        $this->profile->unpin($book);

        Toast::success(__('Desafixado'), $book->title, null, $undo->remember($snapshot));

        return back();
    }
}

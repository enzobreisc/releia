<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Http\Presenters\BookPresenter;
use App\Http\Requests\PinBookRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Book;
use App\Services\BookLookup\GoogleBooksKey;
use App\Services\GoalService;
use App\Services\LocaleService;
use App\Services\ProfileService;
use App\Services\StatsService;
use App\Services\UndoService;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profile,
        private readonly StatsService $stats,
        private readonly GoalService $goals,
        private readonly GoogleBooksKey $googleBooksKey,
    ) {}

    public function show(): Response
    {
        return Inertia::render('profile', [
            'reader' => $this->profile->reader(),
            'locales' => Locale::options(),
            'google_books_key' => [
                'saved_ending' => $this->googleBooksKey->savedEnding(),
                'has_environment_key' => $this->googleBooksKey->fromEnvironment() !== null,
            ],
            'since' => $this->stats->period(null)->start->format('Y-m'),
            'goals' => [
                'yearly' => $this->goals->yearly(),
                'daily' => $this->goals->daily(),
            ],
            'pinned' => $this->profile->pinned()->map(fn (Book $book) => [
                ...BookPresenter::card($book),
                'genre' => $book->genre,
            ]),
            'pin_options' => Book::query()
                ->whereNotIn('id', $this->profile->pinnedIds())
                ->orderByRaw('title COLLATE NOCASE')
                ->get(['id', 'title'])
                ->map(fn (Book $book) => ['id' => $book->id, 'title' => $book->title]),
            'pin_limit' => ProfileService::MAX_PINS,
            'activity' => $this->profile->recentActivity(),
        ]);
    }

    public function update(UpdateProfileRequest $request, GoalService $goals, LocaleService $locales): RedirectResponse
    {
        $data = $request->validated();

        $this->profile->updateReader($data['name'] ?? null, $data['bio'] ?? null);
        $goals->save($request->yearlyGoal(), $request->dailyGoal());
        $locales->change(Locale::from($data['locale']));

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

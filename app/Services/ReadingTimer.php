<?php

namespace App\Services;

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\ReadingSession;
use App\Models\Setting;
use App\Support\Number;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Timer for the day's reading (menu bar window). It lives in settings, not in the
 * window, so it keeps counting with the window closed or the app reopened.
 * There is only one timer at a time.
 *
 * @phpstan-type TimerState array{book_id: int, start_page: int, page: int, started_at: string, paused_at: string|null, paused_seconds: int}
 */
class ReadingTimer
{
    private const SETTING = 'reading_timer';

    public function __construct(private readonly ReadingService $readings) {}

    /**
     * @return TimerState|null
     */
    public function current(): ?array
    {
        $timer = Setting::get(self::SETTING);

        if (! is_array($timer) || ! isset($timer['book_id'], $timer['started_at'])) {
            return null;
        }

        // Timers saved before the live page existed are still at their starting page.
        $timer['page'] ??= $timer['start_page'];

        /** @var TimerState $timer */
        return $timer;
    }

    /**
     * The starting page is the last one read. Above the logged page, the book advances to it on
     * save (pages read without being logged); below it, the session is a reread.
     */
    public function start(Book $book, int $startPage): void
    {
        $reading = $this->readings->readingFor($book);
        $pages = $book->pages;

        if ($pages !== null && $startPage >= $pages) {
            throw ValidationException::withMessages([
                'start_page' => __('O livro tem :pages páginas.', ['pages' => Number::format($pages)]),
            ]);
        }

        if ($reading->status === ReadingStatus::WantToRead) {
            $this->readings->changeStatus($reading, ReadingStatus::Reading);
        }

        Setting::put(self::SETTING, [
            'book_id' => $book->id,
            'start_page' => $startPage,
            'page' => $startPage,
            'started_at' => CarbonImmutable::now()->toIso8601String(),
            'paused_at' => null,
            'paused_seconds' => 0,
        ]);
    }

    public function movePage(int $page): void
    {
        $timer = $this->current();

        if ($timer === null) {
            return;
        }

        $lastPage = Book::query()->whereKey($timer['book_id'])->value('pages');
        $upperBound = $lastPage === null ? $page : (int) $lastPage;

        $page = max(0, min($upperBound, $page));

        Setting::put(self::SETTING, [...$timer, 'start_page' => min($timer['start_page'], $page), 'page' => $page]);
    }

    public function pause(): void
    {
        $timer = $this->current();

        if ($timer !== null && $timer['paused_at'] === null) {
            Setting::put(self::SETTING, [...$timer, 'paused_at' => CarbonImmutable::now()->toIso8601String()]);
        }
    }

    public function resume(): void
    {
        $timer = $this->current();

        if ($timer !== null && $timer['paused_at'] !== null) {
            Setting::put(self::SETTING, [
                ...$timer,
                'paused_at' => null,
                'paused_seconds' => $timer['paused_seconds'] + $this->secondsSince($timer['paused_at']),
            ]);
        }
    }

    /**
     * @param  TimerState  $timer
     */
    public function elapsedSeconds(array $timer): int
    {
        $end = $timer['paused_at'] === null ? CarbonImmutable::now() : CarbonImmutable::parse($timer['paused_at']);
        $total = (int) CarbonImmutable::parse($timer['started_at'])->diffInSeconds($end, absolute: true);

        return max(0, $total - $timer['paused_seconds']);
    }

    public function finish(int $pageTo, ?int $minutes = null, ?int $pagesRead = null): ?ReadingSession
    {
        $timer = $this->current();

        if ($timer === null) {
            return null;
        }

        $book = Book::query()->findOrFail($timer['book_id']);
        $reading = $this->readings->readingFor($book);

        if ($pageTo <= $timer['start_page']) {
            throw ValidationException::withMessages([
                'page_to' => __('Informe uma página depois da pág. :page.', ['page' => Number::format($timer['start_page'])]),
            ]);
        }

        $minutes ??= max(1, (int) round($this->elapsedSeconds($timer) / 60));
        $details = new SessionDetails(
            pagesRead: $pagesRead,
            startedAt: CarbonImmutable::parse($timer['started_at']),
            endedAt: CarbonImmutable::parse($timer['paused_at'] ?? CarbonImmutable::now()),
        );

        // In a transaction: if the session is refused, the starting page is not kept.
        $session = DB::transaction(function () use ($reading, $timer, $pageTo, $minutes, $details) {
            if ($pageTo <= $reading->current_page) {
                return $this->readings->registerReread($reading, $timer['start_page'], $pageTo, $minutes, Carbon::today(), $details);
            }

            // Pages read before the timer, unlogged: the book advances up to the starting page.
            if ($timer['start_page'] > $reading->current_page) {
                $reading->current_page = $timer['start_page'];
                $reading->save();
            }

            return $this->readings->registerSession($reading, $pageTo, $minutes, Carbon::today(), $details);
        });

        $this->discard();

        return $session;
    }

    public function discard(): void
    {
        Setting::query()->whereKey(self::SETTING)->delete();
    }

    private function secondsSince(string $moment): int
    {
        return (int) CarbonImmutable::parse($moment)->diffInSeconds(CarbonImmutable::now(), absolute: true);
    }
}

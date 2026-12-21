<?php

namespace App\Services;

use App\Enums\BookSource;
use App\Enums\ReadingStatus;
use App\Exceptions\LibraryNotEmpty;
use App\Models\Book;
use App\Models\Reading;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Fixed data (no randomness), so the sample numbers are always the same.
 */
class SampleLibrary
{
    private const YEARLY_GOAL = 12;

    /**
     * @var list<array{0: string, 1: list<string>, 2: int, 3: string, 4: string, 5: string|null, 6: string|null, 7: int|null}>
     */
    private const BOOKS = [
        ['Torto Arado', ['Itamar Vieira Junior'], 264, 'Romance', 'read', '2026-01-03', '2026-01-20', 5],
        ['Sapiens', ['Yuval Noah Harari'], 464, 'História', 'read', '2026-02-01', '2026-03-02', 4],
        ['Clean Code', ['Robert C. Martin'], 431, 'Tecnologia', 'read', '2026-03-10', '2026-04-08', 4],
        ['Dom Casmurro', ['Machado de Assis'], 256, 'Ficção', 'read', '2026-04-12', '2026-04-25', 3],
        ['Pequeno Manual Antirracista', ['Djamila Ribeiro'], 128, 'Não ficção', 'read', '2026-05-01', '2026-05-06', 5],
        ['O Hobbit', ['J. R. R. Tolkien'], 310, 'Fantasia', 'read', '2026-06-01', '2026-06-16', 4],
        ['Histórias Extraordinárias', ['Edgar Allan Poe'], 220, 'Ficção', 'read', '2026-07-02', '2026-07-10', 3],
        ['O Alquimista', ['Paulo Coelho'], 208, 'Ficção', 'read', '2026-08-03', '2026-08-07', 2],
        ['Refactoring', ['Martin Fowler'], 448, 'Tecnologia', 'reading', '2026-09-01', null, null],
        ['Memórias Póstumas de Brás Cubas', ['Machado de Assis'], 262, 'Ficção', 'reading', '2026-10-01', null, null],
        ['Ensaio sobre a cegueira', ['José Saramago'], 310, 'Ficção', 'abandoned', '2026-02-10', '2026-02-20', null],
        ['Duna', ['Frank Herbert'], 688, 'Ficção', 'want_to_read', null, null, null],
    ];

    public function __construct(private readonly LibraryService $library) {}

    /**
     * @throws LibraryNotEmpty
     */
    public function load(): void
    {
        DB::transaction(function () {
            if (! $this->library->isEmpty()) {
                throw new LibraryNotEmpty;
            }

            $this->createBooks();

            if (Setting::get(GoalService::YEARLY_SETTING) === null) {
                Setting::put(GoalService::YEARLY_SETTING, self::YEARLY_GOAL);
            }
        });
    }

    private function createBooks(): void
    {
        foreach (self::BOOKS as [$title, $authors, $pages, $genre, $status, $started, $finished, $rating]) {
            $book = Book::create([
                'title' => $title,
                'pages' => $pages,
                'genre' => $genre,
                'source' => BookSource::Manual,
            ]);
            $book->syncAuthors($authors);
            $book->refreshSearchText();

            $reading = $book->readings()->create([
                'status' => ReadingStatus::from($status),
                'started_at' => $started,
                'finished_at' => $finished,
                'rating' => $rating,
                'current_page' => $status === 'read' ? $pages : 0,
            ]);

            if ($started !== null) {
                $this->addSessions($reading, $status, $pages, $started, $finished);
            }

            // Current page follows the last session, as real logging does.
            $lastPage = (int) $reading->sessions()->max('page_to');
            $reading->update(['current_page' => max($reading->current_page, $lastPage)]);
        }
    }

    private function addSessions(Reading $reading, string $status, int $pages, string $started, ?string $finished): void
    {
        $start = Carbon::parse($started);
        $end = $finished !== null ? Carbon::parse($finished) : Carbon::parse('2026-10-14');

        $target = match ($status) {
            'read' => $pages,
            'reading' => 90,
            'abandoned' => 40,
            default => 0,
        };

        if ($target === 0) {
            return;
        }

        $days = [];

        for ($day = $start->copy(); $day->lte($end); $day = $day->addDays(2)) {
            $days[] = $day->toDateString();
        }

        if ($status === 'read' && end($days) !== $end->toDateString()) {
            $days[] = $end->toDateString();
        }

        $chunk = intdiv($target, count($days));
        $from = 1;

        foreach ($days as $index => $day) {
            $last = $index === count($days) - 1;
            $to = $last ? $from + $chunk + ($target % count($days)) - 1 : $from + $chunk - 1;

            $reading->sessions()->create([
                'read_on' => $day,
                'page_from' => $from,
                'page_to' => max($from, $to),
                'pages_read' => max($from, $to) - $from + 1,
                'minutes' => null,
            ]);

            $from = $to + 1;
        }
    }
}

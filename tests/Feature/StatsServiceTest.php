<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\Reading;
use App\Models\ReadingSession;
use App\Models\Setting;
use App\Services\StatsService;
use App\Support\StatsPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/*
 * Small sample with hand-computed figures. Today is 14 Oct 2026 (287 days elapsed in the year).
 *
 * Books finished in 2026: A1 (10 to 14 Jan, 5 days), B1 (1 to 31 Mar, 31 days, no sessions),
 * C1 (30 Mar, 1 day) and A2 (reread of A, 1 to 2 Jun, 2 days). Total: 4.
 * Pages: sessions sum to 470 (A1 200, A2 40, C1 150, D 70, E 10) + B1 without sessions (300) = 770.
 * Days with sessions: 10 distinct dates. Longest streak: 3 (10 to 12 Jan). Current: 2 (13 and 14 Oct).
 */
beforeEach(function () {
    Carbon::setTestNow('2026-10-14 12:00:00');
});

/** @return array<string, Reading> */
function statsSample2026(): array
{
    $a = Book::factory()->withAuthors(['Ana'])->create(['title' => 'Livro A', 'pages' => 200, 'genre' => 'Romance']);
    $b = Book::factory()->withAuthors(['Bruno'])->create(['title' => 'Livro B', 'pages' => 300, 'genre' => 'Ficção']);
    $c = Book::factory()->withAuthors(['Ana', 'Carla'])->create(['title' => 'Livro C', 'pages' => 150, 'genre' => 'Romance']);
    $d = Book::factory()->withAuthors(['Dário'])->create(['title' => 'Livro D', 'pages' => 400, 'genre' => 'Tecnologia']);
    $e = Book::factory()->withAuthors(['Elisa'])->create(['title' => 'Livro E', 'pages' => 250, 'genre' => 'História']);
    $f = Book::factory()->withAuthors(['Fábio'])->create(['title' => 'Livro F', 'pages' => 100, 'genre' => 'Romance']);

    $readings = [
        'a1' => statsReading($a, ReadingStatus::Read, '2026-01-10', '2026-01-14', 5),
        'a2' => statsReading($a, ReadingStatus::Read, '2026-06-01', '2026-06-02', 5),
        'b1' => statsReading($b, ReadingStatus::Read, '2026-03-01', '2026-03-31', 3),
        'c1' => statsReading($c, ReadingStatus::Read, '2026-03-30', '2026-03-30', 4),
        'd1' => statsReading($d, ReadingStatus::Reading, '2026-08-01', null),
        'e1' => statsReading($e, ReadingStatus::Abandoned, '2026-02-01', '2026-02-05'),
        'f1' => statsReading($f, ReadingStatus::Read, '2025-12-20', '2025-12-31', 2),
    ];

    statsSession($readings['a1'], '2026-01-10', 1, 50);
    statsSession($readings['a1'], '2026-01-11', 51, 100);
    statsSession($readings['a1'], '2026-01-12', 101, 150);
    statsSession($readings['a1'], '2026-01-14', 151, 200);
    statsSession($readings['a2'], '2026-06-01', 1, 40);
    statsSession($readings['c1'], '2026-03-30', 1, 150);
    statsSession($readings['d1'], '2026-08-01', 1, 30);
    statsSession($readings['d1'], '2026-10-13', 31, 50);
    statsSession($readings['d1'], '2026-10-14', 51, 70);
    statsSession($readings['e1'], '2026-02-01', 1, 10);

    return $readings;
}

function statsReading(Book $book, ReadingStatus $status, string $start, ?string $end, ?int $rating = null): Reading
{
    return Reading::factory()->for($book)->create([
        'status' => $status,
        'started_at' => $start,
        'finished_at' => $end,
        'rating' => $rating,
    ]);
}

function statsSession(Reading $reading, string $day, int $from, int $to): ReadingSession
{
    return ReadingSession::factory()->for($reading)->create([
        'read_on' => $day,
        'page_from' => $from,
        'page_to' => $to,
        'minutes' => null,
    ]);
}

test('indicadores do ano batem com o cálculo manual', function () {
    statsSample2026();

    expect(app(StatsService::class)->indicators(StatsPeriod::year(2026)))->toBe([
        'books_read' => 4,
        'rereads' => 1,
        'pages_read' => 770,
        'pages_per_day' => 2.7,                  // 770 ÷ 287 elapsed days
        'pages_per_reading_day' => 47.0,         // 470 session pages ÷ 10 reading days
        'reading_days' => 10,
        'days_per_book' => 9.8,                  // (5 + 31 + 1 + 2) ÷ 4 = 9.75
    ]);
});

test('leitura sem sessão usa as páginas do livro concluído', function () {
    $book = Book::factory()->create(['pages' => 180]);
    statsReading($book, ReadingStatus::Read, '2026-05-01', '2026-05-10');

    $indicators = app(StatsService::class)->indicators(StatsPeriod::year(2026));

    expect($indicators['pages_read'])->toBe(180)
        ->and($indicators['reading_days'])->toBe(0)
        ->and($indicators['pages_per_reading_day'])->toBeNull();
});

test('releitura conta cada leitura como um livro lido', function () {
    statsSample2026();
    $service = app(StatsService::class);

    // Book A was read twice in 2026 (a1 and a2): both count.
    expect($service->indicators(StatsPeriod::year(2026))['books_read'])->toBe(4)
        ->and($service->topAuthors(StatsPeriod::year(2026)))->toBe([['label' => 'Ana', 'count' => 3]]);
});

test('o ano filtra pelas datas de fim e de sessão', function () {
    statsSample2026();
    $service = app(StatsService::class);

    // f1 finished on 31 Dec 2025: it counts for 2025 and is outside 2026.
    $year2025 = $service->indicators(StatsPeriod::year(2025));

    expect($year2025['books_read'])->toBe(1)
        ->and($year2025['pages_read'])->toBe(100);

    // A session timed on 31 Dec 2026 still counts for the year.
    $reading = Reading::query()->where('status', ReadingStatus::Reading)->first();
    ReadingSession::factory()->for($reading)->create([
        'read_on' => Carbon::parse('2026-12-31 18:00:00'),
        'page_from' => 1,
        'page_to' => 10,
        'minutes' => null,
    ]);

    expect($service->indicators(StatsPeriod::year(2026))['pages_read'])->toBe(780);
});

test('gêneros são contados por livros concluídos, todos eles', function () {
    statsSample2026();

    expect(app(StatsService::class)->genres(StatsPeriod::year(2026)))->toBe([
        ['label' => 'Romance', 'count' => 3],
        ['label' => 'Ficção', 'count' => 1],
    ]);
});

test('o total de autores conta os distintos, e o líder é o mais lido', function () {
    statsSample2026();
    $service = app(StatsService::class);
    $period = StatsPeriod::year(2026);

    // Ana, Bruno and Carla: Ana leads with the two readings of A and the one of C.
    expect($service->authorTotal($period))->toBe(3)
        ->and($service->topAuthors($period))->toBe([['label' => 'Ana', 'count' => 3]]);
});

test('autores empatados no topo são todos listados, em ordem alfabética', function () {
    $ana = Book::factory()->withAuthors(['Ana'])->create();
    $bruno = Book::factory()->withAuthors(['Bruno'])->create();
    $carla = Book::factory()->withAuthors(['Carla'])->create();
    statsReading($carla, ReadingStatus::Read, '2026-02-10', '2026-02-12');
    statsReading($ana, ReadingStatus::Read, '2026-01-10', '2026-01-12');
    statsReading($bruno, ReadingStatus::Read, '2026-03-10', '2026-03-12');

    expect(app(StatsService::class)->topAuthors(StatsPeriod::year(2026)))->toBe([
        ['label' => 'Ana', 'count' => 1],
        ['label' => 'Bruno', 'count' => 1],
        ['label' => 'Carla', 'count' => 1],
    ]);

    statsReading($ana, ReadingStatus::Read, '2026-04-10', '2026-04-12');
    expect(app(StatsService::class)->topAuthors(StatsPeriod::year(2026)))->toBe([
        ['label' => 'Ana', 'count' => 2],
    ]);
});

test('sem leituras concluídas não há autor líder', function () {
    $service = app(StatsService::class);

    expect($service->authorTotal(StatsPeriod::year(2026)))->toBe(0)
        ->and($service->topAuthors(StatsPeriod::year(2026)))->toBe([]);
});

test('mais rápido, mais longo e melhor mês', function () {
    statsSample2026();
    $service = app(StatsService::class);
    $period = StatsPeriod::year(2026);

    $extremes = $service->extremes($period);

    expect($extremes['fastest']->book->title)->toBe('Livro C')   // 1 day
        ->and($extremes['longest']->book->title)->toBe('Livro B') // 300 pages
        ->and($service->bestMonth($period))->toBe(['month' => '2026-03', 'count' => 2]);
});

test('sequência atual e maior', function () {
    statsSample2026();

    expect(app(StatsService::class)->streaks(StatsPeriod::year(2026)))->toBe([
        'current' => 2, // 13 and 14 Oct
        'longest' => 3, // 10 to 12 Jan
        'longest_from' => '2026-01-10',
        'longest_to' => '2026-01-12',
    ]);
});

test('a maior sequência guarda as datas da primeira de mesmo tamanho', function () {
    $reading = statsReading(Book::factory()->create(), ReadingStatus::Reading, '2026-01-01', null);
    statsSession($reading, '2026-02-01', 1, 10);
    statsSession($reading, '2026-02-02', 11, 20);
    statsSession($reading, '2026-05-10', 1, 10);
    statsSession($reading, '2026-05-11', 11, 20);

    expect(app(StatsService::class)->streaks(StatsPeriod::year(2026)))->toMatchArray([
        'longest' => 2,
        'longest_from' => '2026-02-01',
        'longest_to' => '2026-02-02',
    ]);
});

test('sem sessões a maior sequência não tem datas', function () {
    expect(app(StatsService::class)->streaks(StatsPeriod::year(2026)))->toBe([
        'current' => 0,
        'longest' => 0,
        'longest_from' => null,
        'longest_to' => null,
    ]);
});

test('sequência atual vale até ontem quando hoje não teve leitura', function () {
    $reading = statsReading(Book::factory()->create(), ReadingStatus::Reading, '2026-10-01', null);
    statsSession($reading, '2026-10-12', 1, 10);
    statsSession($reading, '2026-10-13', 11, 20);

    expect(app(StatsService::class)->streaks(StatsPeriod::year(2026))['current'])->toBe(2);
});

test('livros e páginas por mês, com zeros, somam as páginas do ano', function () {
    statsSample2026();
    $service = app(StatsService::class);

    $buckets = $service->bucketTotals(StatsPeriod::year(2026));

    expect(array_column($buckets, 'books'))->toBe([1, 0, 2, 0, 0, 1, 0, 0, 0, 0, 0, 0])
        // Jan: sessions of A1. Feb: E1. Mar: C1 sessions and B1 without sessions (300). Jun: A2. Aug: D1. Oct: D1.
        ->and(array_column($buckets, 'pages'))->toBe([200, 10, 450, 0, 0, 40, 0, 30, 0, 40, 0, 0])
        ->and(array_sum(array_column($buckets, 'pages')))->toBe($service->indicators(StatsPeriod::year(2026))['pages_read']);
});

test('livros e páginas por ano no histórico', function () {
    statsSample2026();

    expect(app(StatsService::class)->bucketTotals(StatsPeriod::history(CarbonImmutable::parse('2025-12-01'))))->toBe([
        ['key' => '2025', 'books' => 1, 'pages' => 100],
        ['key' => '2026', 'books' => 4, 'pages' => 770],
    ]);
});

test('previsão do ano usa a meta salva', function () {
    statsSample2026();
    Setting::put('yearly_goal', 12);
    $service = app(StatsService::class);

    // 4 books ÷ 287 days × 365 = 5.02; goal 12.
    expect($service->forecast(StatsPeriod::year(2026)))->toBe(['projection' => 5, 'goal' => 12, 'books' => 4])
        ->and($service->forecast(StatsPeriod::year(2025)))->toBeNull();
});

test('mapa de calor marca os níveis pelas páginas do dia', function () {
    statsSample2026();

    $days = collect(app(StatsService::class)->heatmap(StatsPeriod::year(2026)))->keyBy('date');

    expect($days)->toHaveCount(365)
        ->and($days['2026-01-10'])->toMatchArray(['pages' => 50, 'level' => 3])
        ->and($days['2026-02-01'])->toMatchArray(['pages' => 10, 'level' => 1])
        ->and($days['2026-03-30'])->toMatchArray(['pages' => 150, 'level' => 4])
        ->and($days['2026-06-01'])->toMatchArray(['pages' => 40, 'level' => 2])
        ->and($days['2026-03-01'])->toMatchArray(['pages' => 0, 'level' => 0]);
});

test('níveis do mapa de calor nos limiares', function (int $pages, int $level) {
    expect(StatsService::heatLevel($pages))->toBe($level);
})->with([
    [0, 0],
    [1, 1],
    [20, 1],
    [21, 2],
    [40, 2],
    [41, 3],
    [70, 3],
    [71, 4],
]);

test('melhores leituras do ano pela nota, com desempate por páginas e data', function () {
    $readings = statsSample2026();

    $top = app(StatsService::class)->topRated(StatsPeriod::year(2026));

    // A2 and A1 both have rating 5 and 200 pages; A2 is more recent, so it comes first.
    expect($top->pluck('id')->all())->toBe([
        $readings['a2']->id,
        $readings['a1']->id,
        $readings['c1']->id,
        $readings['b1']->id,
    ]);
});

test('o Wrapped junta as métricas do ano', function () {
    statsSample2026();

    $wrapped = app(StatsService::class)->wrapped(2026);

    expect($wrapped['indicators']['books_read'])->toBe(4)
        ->and($wrapped['genre'])->toBe(['label' => 'Romance', 'count' => 3])
        ->and($wrapped['streak']['longest'])->toBe(3)
        ->and($wrapped['best_month'])->toBe(['month' => '2026-03', 'count' => 2]);
});

test('os anos disponíveis vão do primeiro registro até o ano atual', function () {
    statsSample2026();

    expect(app(StatsService::class)->years())->toBe([2026, 2025]);
});

test('estatísticas sem dados nenhum não quebram', function () {
    $service = app(StatsService::class);
    $period = StatsPeriod::year(2026);

    expect($service->indicators($period))->toMatchArray([
        'books_read' => 0,
        'pages_read' => 0,
        'days_per_book' => null,
    ])
        ->and($service->bestMonth($period))->toBeNull()
        ->and($service->extremes($period))->toBe(['fastest' => null, 'longest' => null])
        ->and($service->topRated($period))->toHaveCount(0);
});

<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Services\Ai\Chat\Tools\ReadingTimelineTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use Illuminate\Support\Carbon;

afterEach(fn () => Carbon::setTestNow());

function timelineResult(array $arguments = []): array
{
    return (new ReadingTimelineTool)->run(new ToolArguments($arguments));
}

function timelineBook(string $title, int $pages = 100): Book
{
    return Book::factory()->withAuthors(['Autora'])->create(['title' => $title, 'pages' => $pages]);
}

test('each event counts the readings whose own date falls in the period', function () {
    $finished = timelineBook('Terminado');
    $finished->readings()->create(['status' => ReadingStatus::Read, 'started_at' => '2025-01-05', 'finished_at' => '2025-02-10', 'rating' => 4]);

    $abandoned = timelineBook('Abandonado');
    $abandoned->readings()->create(['status' => ReadingStatus::Abandoned, 'started_at' => '2025-03-01', 'finished_at' => '2025-04-01']);

    $wantToRead = timelineBook('Na fila');
    $wantToRead->readings()->create(['status' => ReadingStatus::WantToRead]);

    $startedBefore = timelineBook('Começado antes');
    $startedBefore->readings()->create(['status' => ReadingStatus::Reading, 'started_at' => '2024-12-20']);

    $result = timelineResult(['year' => 2025]);

    expect($result['finished']['books'])->toBe(1)
        ->and($result['started']['books'])->toBe(2)
        ->and($result['abandoned']['books'])->toBe(1)
        ->and($result['finished']['list'])->toBe([
            ['title' => 'Terminado', 'authors' => ['Autora'], 'date' => '2025-02-10', 'rating' => 4],
        ])
        ->and($result['started']['list'])->toBe([
            ['title' => 'Terminado', 'authors' => ['Autora'], 'date' => '2025-01-05'],
            ['title' => 'Abandonado', 'authors' => ['Autora'], 'date' => '2025-03-01'],
        ])
        ->and($result['started']['list'][0])->not->toHaveKey('rating');
});

test('a reread counts in the period in which it finished', function () {
    $reread = timelineBook('Releitura');
    $reread->readings()->create(['status' => ReadingStatus::Read, 'started_at' => '2024-01-01', 'finished_at' => '2024-02-01']);
    $reread->readings()->create(['status' => ReadingStatus::Read, 'started_at' => '2025-06-01', 'finished_at' => '2025-07-01']);

    $result = timelineResult(['year' => 2025]);

    expect($result['finished']['books'])->toBe(1)
        ->and($result['started']['books'])->toBe(1)
        ->and($result['finished']['list'])->toBe([
            ['title' => 'Releitura', 'authors' => ['Autora'], 'date' => '2025-07-01', 'rating' => null],
        ]);
});

test('the month filter leaves out the other months of the year', function () {
    timelineBook('Fevereiro')->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2025-02-28']);
    timelineBook('Março')->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2025-03-01']);

    $result = timelineResult(['year' => 2025, 'month' => 3]);

    expect($result['period'])->toBe(['year' => 2025, 'month' => 3])
        ->and($result['finished']['books'])->toBe(1)
        ->and($result['finished']['list'])->toBe([
            ['title' => 'Março', 'authors' => ['Autora'], 'date' => '2025-03-01', 'rating' => null],
        ]);
});

test('a month without a year uses the current year', function () {
    Carbon::setTestNow('2026-05-10 10:00:00');
    timelineBook('Este ano')->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2026-05-02']);
    timelineBook('Ano passado')->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2025-05-02']);

    $result = timelineResult(['month' => 5]);

    expect($result['period'])->toBe(['year' => 2026, 'month' => 5])
        ->and($result['finished']['books'])->toBe(1);
});

test('finished pages sum the pages of the books finished in the period', function () {
    timelineBook('Primeiro', 100)->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2025-03-10']);
    timelineBook('Segundo', 250)->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2025-08-10']);
    timelineBook('Fora do período', 999)->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2024-12-31']);

    expect(timelineResult(['year' => 2025])['finished']['pages'])->toBe(350);
});

test('the finished list is capped and the totals still count every book', function () {
    foreach (range(1, 31) as $number) {
        timelineBook("Livro {$number}")->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2025-01-01']);
    }

    $result = timelineResult(['year' => 2025]);

    expect($result['finished']['books'])->toBe(31)
        ->and($result['finished']['pages'])->toBe(3100)
        ->and($result['finished']['list'])->toHaveCount(30)
        ->and($result['note'])->toBe('A lista está incompleta; use os totais.');
});

test('the note is absent when no list is truncated', function () {
    timelineBook('Único')->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2025-01-01']);

    expect(timelineResult(['year' => 2025]))->not->toHaveKey('note');
});

test('an empty period gives zero totals and empty lists', function () {
    expect(timelineResult(['year' => 2010]))->toBe([
        'period' => ['year' => 2010, 'month' => null],
        'finished' => ['books' => 0, 'pages' => 0, 'list' => []],
        'started' => ['books' => 0, 'list' => []],
        'abandoned' => ['books' => 0, 'list' => []],
    ]);
});

test('a whole year counts the finished books by month and names the busiest months', function () {
    foreach (['2025-01-10', '2025-03-02', '2025-03-20', '2025-05-05', '2025-05-28', '2025-07-01'] as $index => $date) {
        timelineBook("Livro {$index}")->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => $date]);
    }

    $finished = timelineResult(['year' => 2025])['finished'];

    expect($finished['by_month'])->toBe([
        ['month' => 1, 'books' => 1],
        ['month' => 3, 'books' => 2],
        ['month' => 5, 'books' => 2],
        ['month' => 7, 'books' => 1],
    ])->and($finished['busiest_months'])->toBe([
        ['month' => 3, 'books' => 2],
        ['month' => 5, 'books' => 2],
    ]);
});

test('a single month has no monthly breakdown', function () {
    timelineBook('Único')->readings()->create(['status' => ReadingStatus::Read, 'finished_at' => '2025-03-02']);

    expect(timelineResult(['year' => 2025, 'month' => 3])['finished'])->not->toHaveKeys(['by_month', 'busiest_months']);
});

test('the year is required so the model never calls the tool without arguments', function () {
    expect((new ReadingTimelineTool)->definition()->toArray()['function']['parameters']['required'])->toBe(['year']);
});

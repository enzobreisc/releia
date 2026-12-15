<?php

use App\Models\Book;
use App\Models\QueueItem;
use App\Services\Ai\Chat\Tools\GetQueueTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use Illuminate\Support\Carbon;

function enqueue(string $title, ?int $pages, int $position): void
{
    $book = Book::factory()->withAuthors(['Autor da fila'])->create(['title' => $title, 'pages' => $pages]);

    QueueItem::create(['book_id' => $book->id, 'position' => $position, 'added_at' => Carbon::now()]);
}

function queueResult(): array
{
    return (new GetQueueTool)->run(new ToolArguments([]));
}

test('the queue lists the books in position order', function () {
    enqueue('Terceiro', 200, 3);
    enqueue('Primeiro', 150, 1);
    enqueue('Segundo', 300, 2);

    $result = queueResult();

    expect(array_column($result['items'], 'title'))->toBe(['Primeiro', 'Segundo', 'Terceiro'])
        ->and(array_column($result['items'], 'position'))->toBe([1, 2, 3]);
});

test('the queue reports the total pages and the shortest and longest books', function () {
    enqueue('Médio', 250, 1);
    enqueue('Fino', 90, 2);
    enqueue('Grosso', 700, 3);

    $result = queueResult();

    expect($result)->toMatchArray([
        'count' => 3,
        'total_pages' => 1040,
        'shortest' => 'Fino',
        'longest' => 'Grosso',
    ]);
});

test('books without a page count are left out of the totals and the extremes', function () {
    enqueue('Sem páginas', null, 1);
    enqueue('Com páginas', 320, 2);

    $result = queueResult();

    expect($result)->toMatchArray([
        'count' => 2,
        'total_pages' => 320,
        'shortest' => 'Com páginas',
        'longest' => 'Com páginas',
    ]);
});

test('an empty queue has no totals and no extremes', function () {
    expect(queueResult())->toMatchArray([
        'count' => 0,
        'total_pages' => 0,
        'shortest' => null,
        'longest' => null,
        'items' => [],
    ]);
});

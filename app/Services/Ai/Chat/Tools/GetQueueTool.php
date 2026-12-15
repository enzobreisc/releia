<?php

namespace App\Services\Ai\Chat\Tools;

use App\Models\QueueItem;
use App\Services\Ai\Chat\ToolDefinition;
use Illuminate\Support\Collection;

final class GetQueueTool implements ChatTool
{
    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'get_queue',
            description: 'Lista a fila de leitura na ordem de prioridade, com o total de páginas, o livro mais curto e o mais longo. '.
                'Use filtros somente quando o usuário pedir.',
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $items = QueueItem::query()
            ->with(['book.authors', 'book.currentReading'])
            ->orderBy('position')
            ->get();

        $withPages = $items->filter(fn (QueueItem $item): bool => $item->book->pages !== null);

        return [
            'count' => $items->count(),
            'total_pages' => (int) $withPages->sum(fn (QueueItem $item): int => $item->book->pages),
            'shortest' => $this->titleOfFirst($withPages->sortBy(fn (QueueItem $item): int => $item->book->pages)),
            'longest' => $this->titleOfFirst($withPages->sortByDesc(fn (QueueItem $item): int => $item->book->pages)),
            'items' => $items->map(fn (QueueItem $item): array => [
                'position' => $item->position,
                ...BookSummary::of($item->book),
            ])->values()->all(),
        ];
    }

    /** @param Collection<int, QueueItem> $items */
    private function titleOfFirst(Collection $items): ?string
    {
        return $items->first()?->book->title;
    }
}

<?php

namespace App\Services\Ai\Chat\Tools;

use App\Models\ShoppingItem;
use App\Services\Ai\Chat\ToolDefinition;
use App\Support\Money;
use Illuminate\Support\Collection;

final class GetShoppingListTool implements ChatTool
{
    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'get_shopping_list',
            description: 'Lista os livros que o usuário quer comprar, com preço estimado, loja e prioridade. '.
                'Por padrão mostra só os que ainda não foram comprados. '.
                'Use filtros somente quando o usuário pedir.',
            properties: [
                'include_bought' => ['type' => 'boolean', 'description' => 'Inclui também os livros já comprados.'],
            ],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $items = ShoppingItem::query()
            ->when(! $arguments->flag('include_bought'), fn ($query) => $query->whereNull('bought_at'))
            ->orderBy('id')
            ->get();

        $pricedItems = $items->filter(fn (ShoppingItem $item): bool => $item->estimated_price_cents !== null);
        $totalCents = (int) $pricedItems->sum('estimated_price_cents');

        return [
            'count' => $items->count(),
            'priority_count' => $items->filter(fn (ShoppingItem $item): bool => $item->is_priority)->count(),
            'total_estimated' => Money::format($totalCents),
            'total_estimated_cents' => $totalCents,
            'items_without_price' => $items->count() - $pricedItems->count(),
            'items' => $this->listed($items),
        ];
    }

    /**
     * @param  Collection<int, ShoppingItem>  $items
     * @return list<array<string, mixed>>
     */
    private function listed(Collection $items): array
    {
        return array_values($items->map(fn (ShoppingItem $item): array => [
            'title' => $item->title,
            'author' => $item->author,
            'store' => $item->store_type->value,
            'is_priority' => $item->is_priority,
            'estimated_price' => $item->estimated_price_cents === null ? null : Money::format($item->estimated_price_cents),
            'bought' => $item->bought_at !== null,
        ])->all());
    }
}

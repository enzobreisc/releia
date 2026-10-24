<?php

namespace App\Services;

use App\Enums\StoreType;
use App\Models\ShoppingItem;
use App\Services\PriceLookup\PriceAlert;
use App\Services\PriceLookup\PriceQuote;
use Illuminate\Database\Eloquent\Collection;

/**
 * Keeps the prices of online items up to date, once a day each, and alerts when
 * an item reaches its target price. The looked-up price replaces the one on the
 * item, typed or not. An alert fires once per drop, again only if the price
 * falls further or goes back above the target and then reaches it once more.
 */
class ShoppingPriceWatcher
{
    private const REFRESH_AFTER_HOURS = 24;

    public function __construct(
        private readonly ShoppingService $shopping,
        private readonly PriceAlert $alert,
    ) {}

    /** @return Collection<int, ShoppingItem> */
    public function itemsDue(): Collection
    {
        return ShoppingItem::query()
            ->whereNull('bought_at')
            ->where('store_type', StoreType::Online->value)
            ->whereNotNull('isbn')
            ->where(fn ($query) => $query
                ->whereNull('price_checked_at')
                ->orWhere('price_checked_at', '<=', now()->subHours(self::REFRESH_AFTER_HOURS)))
            ->orderBy('id')
            ->get();
    }

    public function refresh(ShoppingItem $item): ?PriceQuote
    {
        $quote = $this->shopping->lookupPrice($item);

        if ($quote !== null) {
            $this->checkTarget($item);
        }

        return $quote;
    }

    private function checkTarget(ShoppingItem $item): void
    {
        $target = $item->target_price_cents;
        $price = $item->estimated_price_cents;

        if ($target === null || $price === null) {
            return;
        }

        if ($price > $target) {
            $item->forceFill(['target_alerted_cents' => null])->save();

            return;
        }

        $alreadyAlerted = $item->target_alerted_cents !== null && $price >= $item->target_alerted_cents;

        if ($alreadyAlerted) {
            return;
        }

        $this->alert->targetReached($item);
        $item->forceFill(['target_alerted_cents' => $price])->save();
    }
}

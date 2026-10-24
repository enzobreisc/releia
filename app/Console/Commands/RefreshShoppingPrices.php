<?php

namespace App\Console\Commands;

use App\Models\ShoppingItem;
use App\Services\ShoppingPriceWatcher;
use App\Support\Money;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Sleep;

#[Signature('releia:refresh-shopping-prices')]
#[Description('Updates the price of online shopping list items not checked in the last day and alerts on target prices')]
class RefreshShoppingPrices extends Command
{
    /** Spacing between items, so the stores do not see a burst of requests. */
    private const SECONDS_BETWEEN_ITEMS = 3;

    public function handle(ShoppingPriceWatcher $watcher): int
    {
        $items = $watcher->itemsDue();

        foreach ($items as $index => $item) {
            if ($index > 0) {
                Sleep::for(self::SECONDS_BETWEEN_ITEMS)->seconds();
            }

            $this->report($item, $watcher);
        }

        $this->info("{$items->count()} items checked.");

        return self::SUCCESS;
    }

    private function report(ShoppingItem $item, ShoppingPriceWatcher $watcher): void
    {
        $quote = $watcher->refresh($item);

        $this->line($quote === null
            ? "no price: {$item->title}"
            : "{$item->title}: ".Money::format($quote->cents)." ({$quote->source->label()})");
    }
}

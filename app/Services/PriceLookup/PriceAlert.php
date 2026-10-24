<?php

namespace App\Services\PriceLookup;

use App\Models\ShoppingItem;

/** Tells you a shopping list item reached the price you were waiting for. */
interface PriceAlert
{
    public function targetReached(ShoppingItem $item): void;
}

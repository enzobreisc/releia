<?php

namespace App\Services\PriceLookup;

use App\Enums\PriceSource;

/** A store that can tell the lowest price of an edition by its ISBN. */
interface PriceProvider
{
    public function source(): PriceSource;

    /** Price in cents, or null when the edition is not for sale there or the store could not be read. */
    public function lowestPriceCents(string $isbn13): ?int;
}

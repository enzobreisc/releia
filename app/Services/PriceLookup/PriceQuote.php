<?php

namespace App\Services\PriceLookup;

use App\Enums\PriceSource;

final readonly class PriceQuote
{
    public function __construct(
        public PriceSource $source,
        public int $cents,
    ) {}
}

<?php

namespace App\Services;

use App\Services\PriceLookup\AmazonProvider;
use App\Services\PriceLookup\EstanteVirtualProvider;
use App\Services\PriceLookup\PriceProvider;
use App\Services\PriceLookup\PriceQuote;

/**
 * Lowest price of an edition across the stores. A store that fails is skipped,
 * so a captcha on Amazon still leaves the Estante Virtual price.
 */
class PriceLookupService
{
    /** @var list<PriceProvider> */
    private readonly array $providers;

    public function __construct(AmazonProvider $amazon, EstanteVirtualProvider $estanteVirtual)
    {
        $this->providers = [$amazon, $estanteVirtual];
    }

    public function lowestPrice(string $isbn13): ?PriceQuote
    {
        $lowest = null;

        foreach ($this->providers as $provider) {
            $cents = $provider->lowestPriceCents($isbn13);

            if ($cents !== null && ($lowest === null || $cents < $lowest->cents)) {
                $lowest = new PriceQuote($provider->source(), $cents);
            }
        }

        return $lowest;
    }
}

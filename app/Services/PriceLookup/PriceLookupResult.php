<?php

namespace App\Services\PriceLookup;

/** A price, a page read with no listing, or a site that could not be consulted. */
final readonly class PriceLookupResult
{
    private function __construct(
        public PriceStatus $status,
        public ?int $cents,
    ) {}

    public static function found(int $cents): self
    {
        return new self(PriceStatus::Found, $cents);
    }

    public static function noListing(): self
    {
        return new self(PriceStatus::NoListing, null);
    }

    public static function unavailable(): self
    {
        return new self(PriceStatus::Unavailable, null);
    }
}

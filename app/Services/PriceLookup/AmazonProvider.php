<?php

namespace App\Services\PriceLookup;

use App\Enums\PriceSource;
use App\Support\Isbn;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Price of a new copy on Amazon Brazil. The official API requires an affiliate
 * account with recurring sales, so this reads the product page: the ASIN of a
 * printed book is its ISBN-10, and the page embeds the buying options as JSON.
 * Amazon sometimes answers with a captcha; then there is no price until the next try.
 */
class AmazonProvider implements PriceProvider
{
    private const PRODUCT_URL = 'https://www.amazon.com.br/dp/';

    private const BUYING_OPTIONS_PATTERN = '~twister-plus-buying-options-price-data"\s*>(.*?)</div>~s';

    private const CAPTCHA_MARKER = 'validateCaptcha';

    /** Used copies are left to Estante Virtual, which covers far more sellers. */
    private const NEW_COPY = 'NEW';

    private const CENTS_PER_REAL = 100;

    public function source(): PriceSource
    {
        return PriceSource::Amazon;
    }

    public function lowestPriceCents(string $isbn13): ?int
    {
        // ISBNs starting with 979 have no ISBN-10, so no product URL can be derived.
        $asin = Isbn::toIsbn10($isbn13);

        if ($asin === null) {
            return null;
        }

        try {
            $response = StorePage::request()->get(self::PRODUCT_URL.$asin);
        } catch (ConnectionException $e) {
            Log::warning('Amazon unavailable', ['error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            // 404 means the edition is not sold there; anything else is Amazon turning the request away.
            if ($response->status() !== SymfonyResponse::HTTP_NOT_FOUND) {
                Log::warning('Amazon answered with an error', ['status' => $response->status()]);
            }

            return null;
        }

        return $this->priceFrom($response->body());
    }

    private function priceFrom(string $html): ?int
    {
        if (str_contains($html, self::CAPTCHA_MARKER)) {
            Log::warning('Amazon answered with a captcha');

            return null;
        }

        if (preg_match(self::BUYING_OPTIONS_PATTERN, $html, $match) !== 1) {
            return null;
        }

        $groups = json_decode($match[1], true);

        if (! is_array($groups)) {
            Log::warning('Amazon: buying options format changed');

            return null;
        }

        $prices = [];

        foreach ($groups as $offers) {
            foreach (is_array($offers) ? $offers : [] as $offer) {
                if (is_array($offer) && ($offer['buyingOptionType'] ?? null) === self::NEW_COPY && is_numeric($offer['priceAmount'] ?? null)) {
                    $prices[] = (int) round((float) $offer['priceAmount'] * self::CENTS_PER_REAL);
                }
            }
        }

        return $prices === [] ? null : min($prices);
    }
}

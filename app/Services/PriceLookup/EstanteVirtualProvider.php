<?php

namespace App\Services\PriceLookup;

use App\Enums\PriceSource;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;

/**
 * Lowest price of an edition on Estante Virtual (new and used). There is no API:
 * it reads the state the search page embeds in the HTML, so it may stop working
 * if the site changes. Then it returns null and the price stays manual.
 */
class EstanteVirtualProvider implements PriceProvider
{
    private const SEARCH_URL = 'https://www.estantevirtual.com.br/busca';

    private const STATE_MARKER = 'window.__INITIAL_STATE__=';

    public function source(): PriceSource
    {
        return PriceSource::EstanteVirtual;
    }

    public function lowestPriceCents(string $isbn13): ?int
    {
        try {
            $response = StorePage::request()->get(self::SEARCH_URL, ['q' => $isbn13]);
        } catch (ConnectionException $e) {
            Log::warning('Estante Virtual unavailable', ['error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Estante Virtual answered with an error', ['status' => $response->status()]);

            return null;
        }

        return $this->priceFrom($response->body());
    }

    private function priceFrom(string $html): ?int
    {
        $start = strpos($html, self::STATE_MARKER);

        if ($start === false) {
            Log::warning('Estante Virtual: page without the expected state');

            return null;
        }

        // The JSON is followed by more code; leadingObject() reads just the object.
        $json = substr($html, $start + strlen(self::STATE_MARKER));
        $state = json_decode($json, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);

        if ($state === null) {
            $state = $this->leadingObject($json);
        }

        $products = is_array($state) ? ($state['SearchPage']['parentSkus'] ?? null) : null;

        if (! is_array($products)) {
            Log::warning('Estante Virtual: search format changed');

            return null;
        }

        // The "-BK" entry is the catalog book, with the lowest price among the offers.
        // The others are seller listings, often of other books.
        foreach ($products as $product) {
            if (! is_array($product) || ! str_ends_with((string) ($product['code'] ?? ''), '-BK')) {
                continue;
            }

            $cents = $product['salePrice'] ?? null;

            if (is_int($cents) && $cents > 0) {
                return $cents;
            }
        }

        return null;
    }

    /**
     * The state object, ignoring whatever follows it in the script.
     *
     * @return array<mixed>|null
     */
    private function leadingObject(string $text): ?array
    {
        $depth = 0;
        $inString = false;
        $escaped = false;

        for ($i = 0, $length = strlen($text); $i < $length; $i++) {
            $char = $text[$i];

            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($char === '\\') {
                    $escaped = true;
                } elseif ($char === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($char === '"') {
                $inString = true;
            } elseif ($char === '{') {
                $depth++;
            } elseif ($char === '}' && --$depth === 0) {
                $decoded = json_decode(substr($text, 0, $i + 1), true, 512, JSON_INVALID_UTF8_SUBSTITUTE);

                return is_array($decoded) ? $decoded : null;
            }
        }

        return null;
    }
}

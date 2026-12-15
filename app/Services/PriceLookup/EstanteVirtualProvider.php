<?php

namespace App\Services\PriceLookup;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Lowest price of an edition at Estante Virtual (new and used). There is no API: it reads
 * the state the search page embeds in its HTML, so it stops working if the site changes.
 */
class EstanteVirtualProvider
{
    private const SEARCH_URL = 'https://www.estantevirtual.com.br/busca';

    private const STATE_MARKER = 'window.__INITIAL_STATE__=';

    /** The catalogue entry of the edition; the other entries are seller listings, often for other books. */
    private const CATALOGUE_CODE_SUFFIX = '-BK';

    /** Price in cents, or null when the edition is not for sale or the site could not be consulted. */
    public function lowestPriceCents(string $isbn13): ?int
    {
        return $this->lookupPrice($isbn13)->cents;
    }

    public function lookupPrice(string $isbn13): PriceLookupResult
    {
        $html = $this->searchPage($isbn13);

        if ($html === null) {
            return PriceLookupResult::unavailable();
        }

        $products = $this->productsFrom($html);

        if ($products === null) {
            return PriceLookupResult::unavailable();
        }

        return $this->cataloguePrice($products);
    }

    private function searchPage(string $isbn13): ?string
    {
        try {
            $response = Http::timeout(15)
                ->withUserAgent('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36')
                ->withHeaders(['Accept-Language' => 'pt-BR,pt;q=0.9'])
                ->get(self::SEARCH_URL, ['q' => $isbn13]);
        } catch (ConnectionException $e) {
            Log::warning('Estante Virtual indisponível', ['error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Estante Virtual respondeu com erro', ['status' => $response->status()]);

            return null;
        }

        return $response->body();
    }

    /** @return array<mixed>|null */
    private function productsFrom(string $html): ?array
    {
        $start = strpos($html, self::STATE_MARKER);

        if ($start === false) {
            Log::warning('Estante Virtual: página sem o estado esperado');

            return null;
        }

        // The state JSON is often followed by more script code, which makes json_decode fail; leadingObject() reads only the object.
        $json = substr($html, $start + strlen(self::STATE_MARKER));
        $state = json_decode($json, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);

        if ($state === null) {
            $state = $this->leadingObject($json);
        }

        $products = is_array($state) ? ($state['SearchPage']['parentSkus'] ?? null) : null;

        if (! is_array($products)) {
            Log::warning('Estante Virtual: formato da busca mudou');

            return null;
        }

        return $products;
    }

    /** @param array<mixed> $products */
    private function cataloguePrice(array $products): PriceLookupResult
    {
        foreach ($products as $product) {
            if (! is_array($product) || ! str_ends_with((string) ($product['code'] ?? ''), self::CATALOGUE_CODE_SUFFIX)) {
                continue;
            }

            $cents = $product['salePrice'] ?? null;

            if (is_int($cents) && $cents > 0) {
                return PriceLookupResult::found($cents);
            }
        }

        return PriceLookupResult::noListing();
    }

    /**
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

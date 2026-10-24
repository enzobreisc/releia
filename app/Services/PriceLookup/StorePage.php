<?php

namespace App\Services\PriceLookup;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Request for a store's public page. The stores have no API for this, and they
 * serve a different (or blocked) page to clients that do not look like a browser.
 */
final class StorePage
{
    private const TIMEOUT_SECONDS = 15;

    private const USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36';

    public static function request(): PendingRequest
    {
        return Http::timeout(self::TIMEOUT_SECONDS)
            ->withUserAgent(self::USER_AGENT)
            ->withHeaders(['Accept-Language' => 'pt-BR,pt;q=0.9']);
    }
}

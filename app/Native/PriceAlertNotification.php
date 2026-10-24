<?php

namespace App\Native;

use App\Http\Middleware\SetLocale;
use App\Models\ShoppingItem;
use App\Services\PriceLookup\PriceAlert;
use App\Support\Money;
use Native\Desktop\Facades\Notification;

/** macOS notification for a price drop on the shopping list. */
final class PriceAlertNotification implements PriceAlert
{
    public function targetReached(ShoppingItem $item): void
    {
        // Outside the desktop app (tests, artisan in a terminal) there is no notification center.
        if (! config('nativephp-internal.running')) {
            return;
        }

        // Runs from the scheduler, outside the SetLocale middleware.
        app()->setLocale(SetLocale::current()->value);

        Notification::title(__(':title chegou ao seu preço', ['title' => $item->title]))
            ->message(__(':price na :store (alvo: :target)', [
                'price' => Money::format((int) $item->estimated_price_cents),
                'store' => $item->price_source?->label() ?? __('loja'),
                'target' => Money::format((int) $item->target_price_cents),
            ]))
            ->show();
    }
}

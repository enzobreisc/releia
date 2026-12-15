<?php

use App\Enums\StoreType;
use App\Models\ShoppingItem;
use App\Services\Ai\Chat\Tools\GetShoppingListTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use App\Support\Money;
use Illuminate\Support\Carbon;

function wishlistResult(array $arguments = []): array
{
    return (new GetShoppingListTool)->run(new ToolArguments($arguments));
}

test('bought items are hidden unless include_bought is true', function () {
    ShoppingItem::factory()->create(['title' => 'Comprar', 'bought_at' => null]);
    ShoppingItem::factory()->create(['title' => 'Já comprado', 'bought_at' => Carbon::now()]);

    expect(array_column(wishlistResult()['items'], 'title'))->toBe(['Comprar'])
        ->and(array_column(wishlistResult(['include_bought' => true])['items'], 'title'))->toBe(['Comprar', 'Já comprado']);
});

test('the total covers only the listed items and counts the ones without a price', function () {
    ShoppingItem::factory()->create(['estimated_price_cents' => 4000, 'bought_at' => null]);
    ShoppingItem::factory()->create(['estimated_price_cents' => 2500, 'bought_at' => null]);
    ShoppingItem::factory()->create(['estimated_price_cents' => null, 'bought_at' => null]);
    ShoppingItem::factory()->create(['estimated_price_cents' => 9000, 'bought_at' => Carbon::now()]);

    expect(wishlistResult())->toMatchArray([
        'count' => 3,
        'total_estimated' => Money::format(6500),
        'total_estimated_cents' => 6500,
        'items_without_price' => 1,
    ]);
});

test('the priority count covers the listed items', function () {
    ShoppingItem::factory()->create(['is_priority' => true, 'bought_at' => null]);
    ShoppingItem::factory()->create(['is_priority' => false, 'bought_at' => null]);
    ShoppingItem::factory()->create(['is_priority' => true, 'bought_at' => Carbon::now()]);

    expect(wishlistResult()['priority_count'])->toBe(1)
        ->and(wishlistResult(['include_bought' => true])['priority_count'])->toBe(2);
});

test('each item shows its store, its formatted price and whether it is bought', function () {
    ShoppingItem::factory()->create([
        'title' => 'Usado',
        'author' => 'Autora Sebo',
        'store_type' => StoreType::UsedBookstore,
        'estimated_price_cents' => 1250,
        'is_priority' => true,
        'bought_at' => null,
    ]);

    expect(wishlistResult()['items'])->toBe([[
        'title' => 'Usado',
        'author' => 'Autora Sebo',
        'store' => 'used_bookstore',
        'is_priority' => true,
        'estimated_price' => Money::format(1250),
        'bought' => false,
    ]]);
});

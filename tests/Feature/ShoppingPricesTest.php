<?php

use App\Enums\PriceSource;
use App\Enums\StoreType;
use App\Models\ShoppingItem;
use App\Services\PriceLookup\AmazonProvider;
use App\Services\PriceLookup\PriceAlert;
use App\Services\ShoppingBudget;
use App\Services\ShoppingPriceWatcher;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;

const NINETEEN_EIGHTY_FOUR = '9788535914849';

beforeEach(function () {
    Carbon::setTestNow('2026-10-24 12:00:00');
    $this->alerts = new class implements PriceAlert
    {
        /** @var list<string> */
        public array $titles = [];

        public function targetReached(ShoppingItem $item): void
        {
            $this->titles[] = $item->title;
        }
    };
    $this->app->instance(PriceAlert::class, $this->alerts);
});

function amazonProductPage(): string
{
    return (string) file_get_contents(__DIR__.'/../Fixtures/amazon/product.html');
}

/** Both stores answer: Amazon with the recorded page, Estante Virtual with $estanteCents (or nothing). */
function fakeStores(?int $estanteCents, ?string $amazonPage = null): void
{
    $estante = $estanteCents === null
        ? estanteVirtualPage([])
        : estanteVirtualPage([['code' => '00Z-0001-000-BK', 'salePrice' => $estanteCents]]);

    Http::fake([
        'www.amazon.com.br/*' => Http::response($amazonPage ?? amazonProductPage()),
        'www.estantevirtual.com.br/*' => Http::response($estante),
    ]);
}

function onlineItem(array $attributes = []): ShoppingItem
{
    return ShoppingItem::factory()->create([
        'isbn' => NINETEEN_EIGHTY_FOUR,
        'store_type' => StoreType::Online,
        ...$attributes,
    ]);
}

test('amazon price is the new copy from the product page found by ISBN-10', function () {
    Http::fake(['www.amazon.com.br/dp/8535914846' => Http::response(amazonProductPage())]);

    expect(app(AmazonProvider::class)->lowestPriceCents(NINETEEN_EIGHTY_FOUR))->toBe(3100);
});

test('amazon has no price for a captcha, a missing product or a 979 ISBN', function () {
    Http::fake([
        'www.amazon.com.br/dp/8535914846' => Http::response('<form action="/errors/validateCaptcha"></form>'),
        'www.amazon.com.br/dp/8535933395' => Http::response('', 404),
    ]);
    $amazon = app(AmazonProvider::class);

    expect($amazon->lowestPriceCents(NINETEEN_EIGHTY_FOUR))->toBeNull()
        ->and($amazon->lowestPriceCents('9788535933390'))->toBeNull()
        ->and($amazon->lowestPriceCents('9791090636071'))->toBeNull();
    Http::assertSentCount(2);
});

test('price lookup keeps the cheapest store and its name', function () {
    fakeStores(estanteCents: 2500);
    $item = onlineItem(['estimated_price_cents' => null]);

    $this->post(route('shopping.price', $item))->assertRedirect();

    expect($item->refresh()->estimated_price_cents)->toBe(2500)
        ->and($item->price_source)->toBe(PriceSource::EstanteVirtual);
});

test('price lookup falls back to the store that answered', function () {
    fakeStores(estanteCents: null);
    $item = onlineItem(['estimated_price_cents' => null]);

    $this->post(route('shopping.price', $item));

    expect($item->refresh()->estimated_price_cents)->toBe(3100)
        ->and($item->price_source)->toBe(PriceSource::Amazon);
});

test('typing a price by hand clears the store it came from', function () {
    $item = onlineItem(['estimated_price_cents' => 3100, 'price_source' => PriceSource::Amazon]);

    $this->patch(route('shopping.update', $item), ['estimated_price' => '28,00']);

    expect($item->refresh()->price_source)->toBeNull();
});

test('only pending online items with ISBN not checked in the last day are due', function () {
    $due = onlineItem(['price_checked_at' => now()->subHours(25)]);
    $neverChecked = onlineItem(['price_checked_at' => null]);
    onlineItem(['price_checked_at' => now()->subHours(2)]);
    onlineItem(['isbn' => null]);
    onlineItem(['bought_at' => now()]);
    onlineItem(['store_type' => StoreType::UsedBookstore]);

    expect(app(ShoppingPriceWatcher::class)->itemsDue()->modelKeys())->toBe([$due->id, $neverChecked->id]);
});

test('refreshing replaces a typed price with the looked-up one', function () {
    fakeStores(estanteCents: null);
    $item = onlineItem(['estimated_price_cents' => 4500, 'price_source' => null]);

    app(ShoppingPriceWatcher::class)->refresh($item);

    expect($item->refresh()->estimated_price_cents)->toBe(3100);
});

test('target price alerts once per drop and re-arms when the price goes back up', function () {
    $prices = ['amazon' => '31.00', 'estante' => null];
    Http::fake(function (Request $request) use (&$prices) {
        return str_contains($request->url(), 'amazon')
            ? Http::response(str_replace('31.00', $prices['amazon'], amazonProductPage()))
            : Http::response(estanteVirtualPage($prices['estante'] === null ? [] : [['code' => '00Z-0001-000-BK', 'salePrice' => $prices['estante']]]));
    });
    $item = onlineItem(['title' => '1984', 'target_price_cents' => 3200]);
    $watcher = app(ShoppingPriceWatcher::class);

    $watcher->refresh($item);
    $watcher->refresh($item);
    expect($this->alerts->titles)->toBe(['1984']);

    $prices['estante'] = 2900;
    $watcher->refresh($item);
    expect($this->alerts->titles)->toBe(['1984', '1984']);

    $prices = ['amazon' => '35.00', 'estante' => null];
    $watcher->refresh($item);
    expect($item->refresh()->target_alerted_cents)->toBeNull();

    $prices['estante'] = 3000;
    $watcher->refresh($item);
    expect($this->alerts->titles)->toHaveCount(3);
});

test('no alert without a target or above it', function () {
    fakeStores(estanteCents: null);
    $watcher = app(ShoppingPriceWatcher::class);

    $watcher->refresh(onlineItem(['target_price_cents' => null]));
    $watcher->refresh(onlineItem(['target_price_cents' => 3000]));

    expect($this->alerts->titles)->toBe([]);
});

test('a new target can alert again for the same price', function () {
    $item = onlineItem(['target_price_cents' => 3200, 'target_alerted_cents' => 3100]);

    $this->patch(route('shopping.target', $item), ['amount' => '33,00'])->assertRedirect();

    expect($item->refresh()->target_price_cents)->toBe(3300)
        ->and($item->target_alerted_cents)->toBeNull();
});

test('refresh command checks the due items, waiting between them', function () {
    Sleep::fake();
    fakeStores(estanteCents: 2500);
    onlineItem();
    onlineItem();

    $this->artisan('releia:refresh-shopping-prices')->assertSuccessful();

    expect(ShoppingItem::query()->pluck('estimated_price_cents')->all())->toBe([2500, 2500]);
    Sleep::assertSleptTimes(1);
});

test('buying records the price paid, or the estimate when left empty', function () {
    Http::fake();
    $typed = ShoppingItem::factory()->create(['estimated_price_cents' => 4000]);
    $estimated = ShoppingItem::factory()->create(['estimated_price_cents' => 3500]);

    $this->post(route('shopping.buy', $typed), ['queue' => false, 'paid_price' => '37,90']);
    $this->post(route('shopping.buy', $estimated), ['queue' => false]);

    expect($typed->refresh()->paid_price_cents)->toBe(3790)
        ->and($estimated->refresh()->paid_price_cents)->toBe(3500);

    $this->post(route('shopping.unbuy', $typed));

    expect($typed->refresh()->paid_price_cents)->toBeNull();
});

test('budget shows what was paid this month and which items still fit, cheapest first', function () {
    ShoppingBudget::setMonthly(10000);
    ShoppingItem::factory()->create(['bought_at' => '2026-10-03', 'paid_price_cents' => 4000]);
    ShoppingItem::factory()->create(['bought_at' => '2026-09-30', 'paid_price_cents' => 9000]);
    $cheap = ShoppingItem::factory()->create(['estimated_price_cents' => 2000]);
    $fits = ShoppingItem::factory()->create(['estimated_price_cents' => 3500]);
    ShoppingItem::factory()->create(['estimated_price_cents' => 3000]);

    $this->get(route('shopping.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('budget.budget', 10000)
            ->where('budget.spent', 4000)
            ->where('budget.remaining', 6000)
            ->where('budget.affordable_ids', [$cheap->id, ShoppingItem::query()->where('estimated_price_cents', 3000)->value('id')]));

    expect($fits->id)->not->toBeIn(app(ShoppingBudget::class)->summary(now())['affordable_ids']);
});

test('budget is set and cleared from the shopping page', function () {
    $this->put(route('shopping.budget'), ['amount' => '150'])->assertRedirect();
    expect(ShoppingBudget::monthly())->toBe(15000);

    $this->put(route('shopping.budget'), ['amount' => '']);
    expect(ShoppingBudget::monthly())->toBeNull();

    $this->get(route('shopping.index'))->assertInertia(fn (Assert $page) => $page->where('budget', null));
});

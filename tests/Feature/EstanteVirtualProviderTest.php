<?php

use App\Services\PriceLookup\EstanteVirtualProvider;
use App\Services\PriceLookup\PriceLookupResult;
use App\Services\PriceLookup\PriceStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const PROVIDER_TEST_ISBN = '9786580309313';

function lookupPriceFromProvider(): PriceLookupResult
{
    return app(EstanteVirtualProvider::class)->lookupPrice(PROVIDER_TEST_ISBN);
}

test('um preço do catálogo é encontrado com o valor em centavos', function () {
    Http::fake(['www.estantevirtual.com.br/*' => Http::response(estanteVirtualPage([
        ['code' => 'grp-AAA-0001-000', 'name' => 'Outro livro', 'salePrice' => 500],
        ['code' => '00Z-9950-000-BK', 'name' => 'Torto arado', 'salePrice' => 4000],
    ]))]);

    $result = lookupPriceFromProvider();

    expect($result->status)->toBe(PriceStatus::Found)
        ->and($result->cents)->toBe(4000);
    Http::assertSent(fn (Request $request) => $request['q'] === PROVIDER_TEST_ISBN);
});

test('a página lida sem oferta do catálogo é sem oferta, não indisponível', function (array $products) {
    Http::fake(['www.estantevirtual.com.br/*' => Http::response(estanteVirtualPage($products))]);

    $result = lookupPriceFromProvider();

    expect($result->status)->toBe(PriceStatus::NoListing)
        ->and($result->cents)->toBeNull();
})->with([
    'listagem vazia' => [[]],
    'só anúncios de outros vendedores' => [[['code' => 'grp-AAA-0001-000', 'salePrice' => 500]]],
    'entrada do catálogo sem preço' => [[['code' => '00Z-9950-000-BK', 'salePrice' => null]]],
]);

test('a loja que responde 403 é indisponível, não sem oferta', function () {
    Http::fake(['www.estantevirtual.com.br/*' => Http::response('Access Denied', 403)]);

    $result = lookupPriceFromProvider();

    expect($result->status)->toBe(PriceStatus::Unavailable)
        ->and($result->cents)->toBeNull();
});

test('falha de conexão com a loja é indisponível', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    expect(lookupPriceFromProvider()->status)->toBe(PriceStatus::Unavailable);
});

test('página sem o estado esperado é indisponível', function () {
    Http::fake(['www.estantevirtual.com.br/*' => Http::response('<html>mudou tudo</html>')]);

    expect(lookupPriceFromProvider()->status)->toBe(PriceStatus::Unavailable);
});

test('estado sem a lista de produtos é indisponível', function () {
    Http::fake(['www.estantevirtual.com.br/*' => Http::response('<script>window.__INITIAL_STATE__={"SearchPage":{}};</script>')]);

    expect(lookupPriceFromProvider()->status)->toBe(PriceStatus::Unavailable);
});

test('lowestPriceCents devolve null quando a loja bloqueia, como antes', function () {
    Http::fake(['www.estantevirtual.com.br/*' => Http::response('Access Denied', 403)]);

    expect(app(EstanteVirtualProvider::class)->lowestPriceCents(PROVIDER_TEST_ISBN))->toBeNull();
});

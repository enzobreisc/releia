<?php

use App\Models\ShoppingItem;
use App\Services\Ai\Chat\Tools\LookupPriceTool;
use App\Services\Ai\Chat\Tools\ToolArguments;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const TORTO_ARADO_ISBN = '9786580309313';

function lookupPrice(array $arguments): array
{
    return app(LookupPriceTool::class)->run(new ToolArguments($arguments));
}

function fakeEstanteVirtualCheapest(int $cents): void
{
    Http::fake(['www.estantevirtual.com.br/*' => Http::response(estanteVirtualPage([
        ['code' => 'grp-AAA-0001-000', 'name' => 'Outro livro', 'salePrice' => 500],
        ['code' => '00Z-9950-000-BK', 'name' => 'Torto arado', 'salePrice' => $cents],
    ]))]);
}

test('com ISBN informado, devolve o menor preço da Estante Virtual formatado', function () {
    fakeEstanteVirtualCheapest(4590);

    expect(lookupPrice(['title' => 'Torto Arado', 'isbn' => '978-65-80309-31-3']))->toBe([
        'title' => 'Torto Arado',
        'isbn' => TORTO_ARADO_ISBN,
        'store' => 'Estante Virtual',
        'price' => 'R$ 45,90',
        'price_cents' => 4590,
        'found' => true,
        'unavailable' => false,
        'say' => 'O menor preço na Estante Virtual agora é R$ 45,90.',
    ]);
    Http::assertSent(fn (Request $request) => $request['q'] === TORTO_ARADO_ISBN);
});

test('um ISBN inválido é ignorado e o livro da biblioteca fornece o ISBN', function () {
    ratedBook('Torto Arado', 'Itamar Vieira Junior', 5, isbn: TORTO_ARADO_ISBN);
    fakeEstanteVirtualCheapest(4000);

    expect(lookupPrice(['title' => 'torto arado', 'isbn' => '123']))->toMatchArray(['isbn' => TORTO_ARADO_ISBN, 'found' => true]);
});

test('o ISBN vem do livro da biblioteca com título parecido, sem consultar o Open Library', function () {
    ratedBook('Torto Arado', 'Itamar Vieira Junior', 5, isbn: TORTO_ARADO_ISBN);
    fakeEstanteVirtualCheapest(4000);

    expect(lookupPrice(['title' => 'torto arado'])['isbn'])->toBe(TORTO_ARADO_ISBN);
    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'openlibrary.org'));
});

test('o ISBN vem da lista de compras e a resposta diz que o livro está lá com o preço anotado', function () {
    $item = ShoppingItem::factory()->create([
        'title' => 'Torto Arado',
        'isbn' => TORTO_ARADO_ISBN,
        'estimated_price_cents' => 4500,
    ]);
    fakeEstanteVirtualCheapest(3990);

    expect(lookupPrice(['title' => 'Torto Arado']))->toMatchArray([
        'isbn' => TORTO_ARADO_ISBN,
        'price' => 'R$ 39,90',
        'on_shopping_list' => true,
        'estimated_price' => 'R$ 45,00',
    ]);
    expect($item->fresh()->estimated_price_cents)->toBe(4500);
});

test('consultar o preço não altera o item da lista de compras', function () {
    $item = ShoppingItem::factory()->create([
        'title' => 'Torto Arado',
        'isbn' => TORTO_ARADO_ISBN,
        'estimated_price_cents' => 4500,
        'price_checked_at' => null,
    ]);
    $updatedAt = $item->updated_at;
    fakeEstanteVirtualCheapest(3990);

    lookupPrice(['title' => 'Torto Arado']);

    $item->refresh();
    expect($item->estimated_price_cents)->toBe(4500)
        ->and($item->price_checked_at)->toBeNull()
        ->and($item->updated_at)->toEqual($updatedAt);
});

test('um item da lista já comprado não conta como livro da lista de compras', function () {
    ShoppingItem::factory()->create(['title' => 'Torto Arado', 'isbn' => TORTO_ARADO_ISBN, 'bought_at' => now()]);
    Http::fake([
        'openlibrary.org/search.json*' => Http::response(['docs' => []]),
        'www.estantevirtual.com.br/*' => Http::response(estanteVirtualPage([])),
    ]);

    expect(lookupPrice(['title' => 'Torto Arado']))->not->toHaveKey('on_shopping_list');
});

test('o ISBN sai do Open Library pelo título e pelo autor, e o preço vem da Estante Virtual', function () {
    Http::fake([
        'openlibrary.org/search.json*' => Http::response(apiFixture('open-library/search-torto-arado.json')),
        'www.estantevirtual.com.br/*' => Http::response(estanteVirtualPage([
            ['code' => '00Z-9950-000-BK', 'name' => 'Torto arado', 'salePrice' => 4000],
        ])),
    ]);

    expect(lookupPrice(['title' => 'Torto Arado', 'author' => 'Itamar Vieira Junior']))
        ->toMatchArray(['isbn' => TORTO_ARADO_ISBN, 'price' => 'R$ 40,00', 'found' => true, 'unavailable' => false]);
    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'openlibrary.org') && $request['q'] === 'Torto Arado Itamar Vieira Junior');
});

test('no Open Library, um livro de título igual mas de outro autor não serve', function () {
    Http::fake([
        'openlibrary.org/search.json*' => Http::response(['docs' => [[
            'title' => 'Torto Arado',
            'author_name' => ['Outra Pessoa'],
            'isbn' => [TORTO_ARADO_ISBN],
        ]]]),
        'www.estantevirtual.com.br/*' => Http::response(estanteVirtualPage([])),
    ]);

    expect(lookupPrice(['title' => 'Torto Arado', 'author' => 'Itamar Vieira Junior']))
        ->toMatchArray(['isbn' => null, 'price' => null, 'found' => false, 'unavailable' => false]);
});

test('livro sem preço na Estante Virtual devolve found falso e nenhum preço', function () {
    Http::fake(['www.estantevirtual.com.br/*' => Http::response(estanteVirtualPage([]))]);

    expect(lookupPrice(['title' => 'Torto Arado', 'isbn' => TORTO_ARADO_ISBN]))
        ->toMatchArray([
            'isbn' => TORTO_ARADO_ISBN,
            'price' => null,
            'price_cents' => null,
            'found' => false,
            'unavailable' => false,
            'say' => 'Não há oferta desse livro na Estante Virtual agora.',
        ]);
});

test('loja que bloqueia a consulta com 403 devolve unavailable, nunca "sem oferta"', function () {
    Http::fake(['www.estantevirtual.com.br/*' => Http::response('Access Denied', 403)]);

    expect(lookupPrice(['title' => 'Torto Arado', 'isbn' => TORTO_ARADO_ISBN]))
        ->toMatchArray(['price' => null, 'found' => false, 'unavailable' => true])
        ->toHaveKey('say', 'Não consegui consultar o preço agora: a loja bloqueou ou está fora do ar.')
        ->toHaveKey('note', 'Não diga que o livro não está à venda.');
});

test('falha de conexão com a loja devolve unavailable, sem exceção', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    expect(lookupPrice(['title' => 'Torto Arado', 'isbn' => TORTO_ARADO_ISBN]))
        ->toMatchArray(['found' => false, 'unavailable' => true]);
});

test('página da loja com layout mudado devolve unavailable', function () {
    Http::fake(['www.estantevirtual.com.br/*' => Http::response('<html>mudou tudo</html>')]);

    expect(lookupPrice(['title' => 'Torto Arado', 'isbn' => TORTO_ARADO_ISBN]))
        ->toMatchArray(['found' => false, 'unavailable' => true]);
});

test('sem ISBN e sem falha do Open Library, diz que a loja não foi consultada', function () {
    Http::fake();

    expect(lookupPrice(['title' => 'Torto Arado']))
        ->toMatchArray(['isbn' => null, 'found' => false, 'unavailable' => false])
        ->toHaveKey('say', 'Não consegui identificar a edição para consultar o preço.')
        ->toHaveKey('note', 'Não diga que o livro não está à venda.');
});

test('sem título devolve um erro e não consulta nada', function () {
    Http::fake();

    expect(lookupPrice(['author' => 'Itamar Vieira Junior']))->toBe(['error' => 'Informe o título do livro.']);
    Http::assertNothingSent();
});

test('Open Library fora do ar sem ISBN devolve unavailable, sem exceção', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::response('', 500)]);

    expect(lookupPrice(['title' => 'Torto Arado']))
        ->toMatchArray(['isbn' => null, 'found' => false, 'unavailable' => true]);
});

test('um título exato da biblioteca vence o livro que apenas contém o termo', function () {
    ratedBook('Dom', 'Autor Exato', 3, isbn: '9780000000001');
    ratedBook('Dom Casmurro', 'Machado de Assis', 5, isbn: '9780000000002');
    Http::fake(['www.estantevirtual.com.br/*' => Http::response(estanteVirtualPage([]))]);

    expect(lookupPrice(['title' => 'Dom']))->toMatchArray(['isbn' => '9780000000001', 'found' => false]);
    Http::assertSent(fn (Request $request) => $request['q'] === '9780000000001');
});

test('dois livros da biblioteca com o termo no título pedem qual deles, sem consultar a loja', function () {
    ratedBook('Dom Casmurro', 'Machado de Assis', 5, isbn: '9780000000002');
    ratedBook('Dom Quixote', 'Miguel de Cervantes', 4, isbn: '9780000000003');
    Http::fake();

    expect(lookupPrice(['title' => 'Dom']))->toBe([
        'title' => 'Dom',
        'found' => false,
        'ambiguous' => ['Dom Casmurro', 'Dom Quixote'],
        'say' => 'Há mais de um livro com esse nome: Dom Casmurro; Dom Quixote. Qual deles?',
    ]);
    Http::assertNothingSent();
});

test('dois itens da lista de compras com o termo no título pedem qual deles', function () {
    ShoppingItem::factory()->create(['title' => 'Dom Casmurro']);
    ShoppingItem::factory()->create(['title' => 'Dom Quixote']);
    Http::fake();

    expect(lookupPrice(['title' => 'Dom']))
        ->toMatchArray(['found' => false, 'ambiguous' => ['Dom Casmurro', 'Dom Quixote']])
        ->not->toHaveKey('on_shopping_list');
    Http::assertNothingSent();
});

test('um ISBN informado resolve a consulta mesmo com títulos parecidos na biblioteca', function () {
    ratedBook('Dom Casmurro', 'Machado de Assis', 5, isbn: '9780000000002');
    ratedBook('Dom Quixote', 'Miguel de Cervantes', 4, isbn: '9780000000003');
    fakeEstanteVirtualCheapest(4000);

    expect(lookupPrice(['title' => 'Dom', 'isbn' => TORTO_ARADO_ISBN]))
        ->toMatchArray(['isbn' => TORTO_ARADO_ISBN, 'found' => true, 'price' => 'R$ 40,00'])
        ->not->toHaveKey('ambiguous');
});

test('um título parcial da biblioteca devolve o título do livro encontrado e diz de qual livro é o preço', function () {
    ratedBook('Dom Casmurro', 'Machado de Assis', 5, isbn: '9780000000002');
    Http::fake(['www.estantevirtual.com.br/*' => Http::response(estanteVirtualPage([
        ['code' => '00Z-9950-000-BK', 'name' => 'Dom Casmurro', 'salePrice' => 3500],
    ]))]);

    expect(lookupPrice(['title' => 'Dom']))->toBe([
        'title' => 'Dom Casmurro',
        'matched_from' => 'Dom',
        'isbn' => '9780000000002',
        'store' => 'Estante Virtual',
        'price' => 'R$ 35,00',
        'price_cents' => 3500,
        'found' => true,
        'unavailable' => false,
        'say' => 'O preço é de "Dom Casmurro". O menor preço na Estante Virtual agora é R$ 35,00.',
    ]);
});

test('um título parcial da lista de compras devolve o título do item encontrado', function () {
    ShoppingItem::factory()->create(['title' => 'Dom Casmurro', 'isbn' => '9780000000002']);
    Http::fake(['www.estantevirtual.com.br/*' => Http::response(estanteVirtualPage([]))]);

    expect(lookupPrice(['title' => 'Dom']))
        ->toMatchArray([
            'title' => 'Dom Casmurro',
            'matched_from' => 'Dom',
            'isbn' => '9780000000002',
            'on_shopping_list' => true,
            'say' => 'O preço é de "Dom Casmurro". Não há oferta desse livro na Estante Virtual agora.',
        ]);
});

test('um título igual ao do livro encontrado, sem diferença de caixa ou acento, não traz matched_from', function () {
    ratedBook('Torto Arado', 'Itamar Vieira Junior', 5, isbn: TORTO_ARADO_ISBN);
    fakeEstanteVirtualCheapest(4000);

    expect(lookupPrice(['title' => 'torto arado']))
        ->toMatchArray(['title' => 'Torto Arado', 'found' => true, 'say' => 'O menor preço na Estante Virtual agora é R$ 40,00.'])
        ->not->toHaveKey('matched_from');
});

test('um ISBN informado sem livro conhecido com esse ISBN mantém o título pedido', function () {
    fakeEstanteVirtualCheapest(4000);

    expect(lookupPrice(['title' => 'Torto Arado', 'isbn' => TORTO_ARADO_ISBN]))
        ->toMatchArray(['title' => 'Torto Arado', 'isbn' => TORTO_ARADO_ISBN])
        ->not->toHaveKey('matched_from');
});

test('um ISBN informado usa o título do livro da biblioteca que tem esse ISBN', function () {
    ratedBook('Dom Casmurro', 'Machado de Assis', 5, isbn: '9780000000002');
    fakeEstanteVirtualCheapest(4000);

    expect(lookupPrice(['title' => 'Dom', 'isbn' => '978-0-0000-0000-2']))
        ->toMatchArray([
            'title' => 'Dom Casmurro',
            'matched_from' => 'Dom',
            'isbn' => '9780000000002',
            'say' => 'O preço é de "Dom Casmurro". O menor preço na Estante Virtual agora é R$ 40,00.',
        ]);
});

<?php

use App\Enums\ReadingStatus;
use App\Enums\StoreType;
use App\Models\Book;
use App\Models\QueueItem;
use App\Models\Reading;
use App\Models\ReadingSession;
use App\Models\ShoppingItem;
use App\Services\QueueService;
use App\Support\Money;
use App\Support\StoreLinks;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    Carbon::setTestNow('2026-10-14 22:30:00');
});

function wantToRead(array $attributes = []): Book
{
    $book = Book::factory()->create($attributes);
    Reading::factory()->for($book)->create(['status' => ReadingStatus::WantToRead]);

    return $book;
}

function fakeMetadataSources(): void
{
    Http::fake([
        'openlibrary.org/api/books*' => apiFixture('open-library/books-9786580309313.json'),
        'openlibrary.org/search.json*' => apiFixture('open-library/search-isbn-9786580309313.json'),
        'brasilapi.com.br/*' => Http::response([], 404),
        'www.googleapis.com/*' => Http::response([], 429),
        'covers.openlibrary.org/*' => Http::response(str_repeat('x', 4096), 200, ['Content-Type' => 'image/jpeg']),
    ]);
}

test('adiciona ao fim da fila e ignora livro já na fila', function () {
    $first = wantToRead();
    $second = wantToRead();

    $this->post(route('queue.store'), ['book_id' => $first->id])->assertRedirect();
    $this->post(route('queue.store'), ['book_id' => $second->id])->assertRedirect();
    $this->post(route('queue.store'), ['book_id' => $first->id])->assertRedirect();

    expect(QueueItem::query()->orderBy('position')->pluck('book_id')->all())
        ->toBe([$first->id, $second->id])
        ->and(QueueItem::query()->orderBy('position')->pluck('position')->all())->toBe([1, 2]);
});

test('reordena a fila pelos ids e recusa uma lista que não bate com a fila', function () {
    $items = collect([wantToRead(), wantToRead(), wantToRead()])
        ->map(fn (Book $book) => app(QueueService::class)->add($book));

    $reversed = $items->pluck('id')->reverse()->values()->all();

    $this->patch(route('queue.reorder'), ['ids' => $reversed])->assertRedirect();

    expect(QueueItem::query()->orderBy('position')->pluck('id')->all())->toBe($reversed);

    $this->patch(route('queue.reorder'), ['ids' => [$reversed[0], $reversed[1]]])
        ->assertSessionHasErrors('ids');

    expect(QueueItem::query()->orderBy('position')->pluck('id')->all())->toBe($reversed);
});

test('remover um item renumera a fila sem buracos', function () {
    $items = collect([wantToRead(), wantToRead(), wantToRead()])
        ->map(fn (Book $book) => app(QueueService::class)->add($book));

    $this->delete(route('queue.destroy', $items[0]))->assertRedirect();

    expect(QueueItem::query()->orderBy('position')->pluck('position')->all())->toBe([1, 2]);
});

test('o ritmo usa a média dos dias lidos nos últimos 30 dias, ou o padrão sem sessões', function () {
    $queue = app(QueueService::class);

    expect($queue->pace(Carbon::today()))->toBe(['pages_per_day' => 20.0, 'from_sessions' => false]);

    $reading = Reading::factory()->for(wantToRead())->create();
    ReadingSession::factory()->for($reading)->create(['read_on' => '2026-10-10', 'page_from' => 1, 'page_to' => 30]);
    ReadingSession::factory()->for($reading)->create(['read_on' => '2026-10-10', 'page_from' => 31, 'page_to' => 40]);
    ReadingSession::factory()->for($reading)->create(['read_on' => '2026-10-12', 'page_from' => 41, 'page_to' => 50]);
    // Outside the 30-day window: does not count toward the pace.
    ReadingSession::factory()->for($reading)->create(['read_on' => '2026-08-01', 'page_from' => 1, 'page_to' => 500]);

    // Two reading days: 40 pages on the 10th and 10 on the 12th, average 25.
    expect($queue->pace(Carbon::today()))->toBe(['pages_per_day' => 25.0, 'from_sessions' => true]);
});

test('estima dias pelo que falta do livro, arredondando para cima', function () {
    $queue = app(QueueService::class);
    $book = Book::factory()->create(['pages' => 301]);

    expect($queue->estimateDays($book, 20.0))->toBe(16)
        ->and($queue->estimateDays(Book::factory()->create(['pages' => null]), 20.0))->toBeNull();

    Reading::factory()->for($book)->create(['status' => ReadingStatus::Reading, 'current_page' => 281]);

    expect($queue->estimateDays($book->fresh(), 20.0))->toBe(1);
});

test('lista de compras grava o preço em centavos a partir do que foi digitado', function () {
    $this->post(route('shopping.store'), [
        'title' => 'Memórias',
        'store_type' => 'used_bookstore',
        'estimated_price' => '34,90',
    ])->assertRedirect();

    $this->post(route('shopping.store'), [
        'title' => 'Sem preço',
        'store_type' => 'online',
        'estimated_price' => '',
    ])->assertRedirect();

    expect(ShoppingItem::query()->orderBy('id')->pluck('estimated_price_cents')->all())->toBe([3490, null]);
});

test('recusa preço e ISBN inválidos na compra', function () {
    $this->post(route('shopping.store'), [
        'title' => 'X',
        'store_type' => 'bookstore',
        'estimated_price' => '12,345',
    ])->assertSessionHasErrors('estimated_price');

    $this->post(route('shopping.store'), [
        'title' => 'X',
        'store_type' => 'bookstore',
        'isbn' => '123',
    ])->assertSessionHasErrors('isbn');

    expect(ShoppingItem::count())->toBe(0);
});

test('comprar um item sem ISBN cria o livro na estante quero ler e põe na fila', function () {
    $this->post(route('shopping.store'), [
        'title' => 'Memórias de um sebo',
        'author' => 'Fulana',
        'store_type' => 'used_bookstore',
        'estimated_price' => '20,00',
    ]);

    $item = ShoppingItem::sole();

    $this->post(route('shopping.buy', $item), ['queue' => true])->assertRedirect();

    $book = Book::with('authors', 'currentReading')->sole();
    $item->refresh();

    expect($book->title)->toBe('Memórias de um sebo')
        ->and($book->authors->pluck('name')->all())->toBe(['Fulana'])
        ->and($book->currentReading?->status)->toBe(ReadingStatus::WantToRead)
        ->and($item->book_id)->toBe($book->id)
        ->and($item->bought_at)->not->toBeNull()
        ->and(QueueItem::query()->where('book_id', $book->id)->exists())->toBeTrue();

    // Buying again duplicates nothing.
    $this->post(route('shopping.buy', $item), ['queue' => true]);

    expect(Book::count())->toBe(1)
        ->and(QueueItem::count())->toBe(1);
});

test('comprar sem pôr na fila deixa o livro só na biblioteca', function () {
    $this->post(route('shopping.store'), ['title' => 'Só biblioteca', 'store_type' => 'online']);

    $this->post(route('shopping.buy', ShoppingItem::sole()), ['queue' => false]);

    expect(Book::count())->toBe(1)
        ->and(QueueItem::count())->toBe(0);
});

test('comprar com ISBN usa os metadados da fonte', function () {
    fakeMetadataSources();

    $this->post(route('shopping.store'), [
        'title' => 'Torto Arado (anotado)',
        'store_type' => 'bookstore',
        'isbn' => '978-65-80309-31-3',
    ]);

    $this->post(route('shopping.buy', ShoppingItem::sole()), ['queue' => false]);

    $book = Book::sole();

    expect($book->title)->toBe('Torto Arado')
        ->and($book->isbn_13)->toBe('9786580309313')
        ->and($book->source->value)->toBe('open_library');
});

test('comprar um ISBN que já está na biblioteca reaproveita o livro', function () {
    Http::preventStrayRequests();
    $existing = Book::factory()->create(['isbn_13' => '9786580309313']);

    $this->post(route('shopping.store'), [
        'title' => 'Torto Arado',
        'store_type' => 'bookstore',
        'isbn' => '9786580309313',
    ]);

    $this->post(route('shopping.buy', ShoppingItem::sole()), ['queue' => false]);

    expect(Book::count())->toBe(1)
        ->and(ShoppingItem::sole()->book_id)->toBe($existing->id);
});

test('a fila traz itens e estimativas; a lista de compras traz só os pendentes', function () {
    $book = wantToRead(['pages' => 200]);
    app(QueueService::class)->add($book);

    $this->post(route('shopping.store'), ['title' => 'Pendente', 'store_type' => 'bookstore', 'estimated_price' => '10']);
    $this->post(route('shopping.store'), ['title' => 'Outro', 'store_type' => 'online', 'estimated_price' => '5,50']);
    $this->post(route('shopping.buy', ShoppingItem::query()->where('title', 'Outro')->sole()), ['queue' => false]);

    $this->get(route('queue.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('queue')
            ->has('queue', 1)
            ->where('queue.0.estimated_days', 10)
            ->where('pace.pages_per_day', 20));

    $this->get(route('shopping.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('shopping')
            ->has('shopping', 2)
            ->where('totals.pending_count', 1)
            ->where('totals.pending_cents', 1000)
            ->where('shopping.1.bought', true));

    $this->get(route('shopping.index', ['store' => 'online']))
        ->assertInertia(fn (Assert $page) => $page->has('shopping', 1)->where('filters.store', 'online'));
});

test('a fila oferece quero ler e lidos para reler, mas não o que já está nela nem o que está em leitura', function () {
    $queued = wantToRead();
    app(QueueService::class)->add($queued);
    $wanted = wantToRead(['title' => 'A']);
    $finished = Book::factory()->create(['title' => 'B']);
    Reading::factory()->for($finished)->create(['status' => ReadingStatus::Read]);
    $inProgress = Book::factory()->create();
    Reading::factory()->for($inProgress)->create(['status' => ReadingStatus::Reading]);
    Book::factory()->create();

    $this->get(route('queue.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('available', 2)
            ->where('available.0', ['id' => $wanted->id, 'title' => 'A', 'authors' => '', 'cover_url' => null, 'is_reread' => false])
            ->where('available.1', ['id' => $finished->id, 'title' => 'B', 'authors' => '', 'cover_url' => null, 'is_reread' => true]));
});

test('o candidato traz os autores e a capa, buscando autores em uma só consulta', function () {
    $books = collect(range(1, 3))->map(fn (int $number) => wantToRead(['title' => "Livro $number"]));
    $books->each(fn (Book $book) => $book->syncAuthors(['Autora '.$book->id]));

    DB::enableQueryLog();
    $this->get(route('queue.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('available', 3)
            ->where('available.0.authors', 'Autora '.$books[0]->id)
            ->where('available.2.title', 'Livro 3'));
    $authorQueries = collect(DB::getQueryLog())->filter(fn (array $query) => str_contains($query['query'], 'from "authors"'));

    expect($authorQueries)->toHaveCount(1);
});

test('o candidato traz a capa do livro quando ela existe', function () {
    $book = wantToRead(['cover_path' => 'covers/livro.jpg']);

    $this->get(route('queue.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('available.0.cover_url', fn (?string $url) => str_contains($url, "/library/{$book->id}/cover")));
});

test('pôr um livro lido na fila começa uma releitura e desfazer volta ao lido', function () {
    $book = Book::factory()->create();
    $finished = Reading::factory()->for($book)->create(['status' => ReadingStatus::Read, 'rating' => 3]);

    $this->post(route('queue.store'), ['book_id' => $book->id])->assertRedirect();

    $book->unsetRelation('currentReading');

    expect($book->readings()->count())->toBe(2)
        ->and($book->currentReading->status)->toBe(ReadingStatus::WantToRead)
        ->and($finished->fresh()->rating)->toBe(3)
        ->and(QueueItem::query()->pluck('book_id')->all())->toBe([$book->id]);

    $this->post(route('undo', lastToast()['undo']))->assertRedirect();

    expect($book->readings()->count())->toBe(1)
        ->and($book->refresh()->currentReading->status)->toBe(ReadingStatus::Read)
        ->and(QueueItem::query()->exists())->toBeFalse();
});

test('money parsing aceita formatos brasileiros e recusa o que não é valor', function () {
    expect(Money::parseReais('34,90'))->toBe(3490)
        ->and(Money::parseReais('1.234,56'))->toBe(123456)
        ->and(Money::parseReais('1,234.56'))->toBe(123456)
        ->and(Money::parseReais('10'))->toBe(1000)
        ->and(Money::parseReais('R$ 5,5'))->toBe(550)
        ->and(Money::parseReais('34.90'))->toBe(3490)
        ->and(Money::parseReais(''))->toBeNull()
        ->and(Money::parseReais('1,234'))->toBeNull()
        ->and(Money::parseReais('abc'))->toBeNull()
        ->and(StoreType::Online->label())->toBe('Online');
});

test('busca correspondência pelo ISBN só na recarga parcial e marca o que já está na biblioteca', function () {
    fakeMetadataSources();
    Book::factory()->create(['isbn_13' => '9786580309313']);

    $this->get(route('shopping.index', ['match' => '978-65-80309-31-3']))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('matches')
            ->reloadOnly('matches', fn (Assert $reload) => $reload
                ->where('matches.query', '978-65-80309-31-3')
                ->has('matches.items', 1)
                ->where('matches.items.0.title', 'Torto Arado')
                ->whereNot('matches.items.0.library_id', null)));
});

test('link da Amazon colado vira busca pelo ISBN do ASIN', function () {
    fakeMetadataSources();

    $this->get(route('shopping.index', ['match' => 'https://www.amazon.com.br/Torto-Arado/dp/6580309318/ref=sr_1_1']))
        ->assertInertia(fn (Assert $page) => $page
            ->reloadOnly('matches', fn (Assert $reload) => $reload
                ->where('matches.isbn_from_url', '9786580309313')
                ->where('matches.items.0.isbn_13', '9786580309313')));
});

test('link sem ISBN não busca nada nas fontes', function (string $url) {
    Http::preventStrayRequests();

    $this->get(route('shopping.index', ['match' => $url]))
        ->assertInertia(fn (Assert $page) => $page
            ->reloadOnly('matches', fn (Assert $reload) => $reload
                ->where('matches.isbn_from_url', null)
                ->has('matches.items', 0)));
})->with([
    'Amazon sem ASIN de livro' => 'https://www.amazon.com.br/dp/B0ABCDEFGH',
    'outra loja' => 'https://www.estantevirtual.com.br/livros/itamar-vieira-junior/torto-arado',
]);

test('item guarda capa, link colado e a data do preço; o ISBN sai do link da Amazon', function () {
    $this->post(route('shopping.store'), [
        'title' => 'Torto Arado',
        'store_type' => 'online',
        'cover_url' => 'https://covers.openlibrary.org/b/id/1-M.jpg',
        'url' => 'https://www.amazon.com.br/dp/6580309318',
        'estimated_price' => '49,90',
    ])->assertRedirect();

    $item = ShoppingItem::sole();

    expect($item->isbn)->toBe('9786580309313')
        ->and($item->cover_url)->toBe('https://covers.openlibrary.org/b/id/1-M.jpg')
        ->and($item->price_checked_at?->toDateString())->toBe('2026-10-14')
        ->and($item->shopUrl())->toBe('https://www.amazon.com.br/dp/6580309318');
});

test('sem link colado, o item aponta para a busca na Amazon', function () {
    $withIsbn = ShoppingItem::factory()->create(['isbn' => '9786580309313']);
    $withoutIsbn = ShoppingItem::factory()->create(['title' => 'Memórias', 'author' => 'Fulana']);

    expect($withIsbn->shopUrl())->toBe('https://www.amazon.com.br/s?k=9786580309313&i=stripbooks')
        ->and($withoutIsbn->shopUrl())->toBe('https://www.amazon.com.br/s?k=Mem%C3%B3rias+Fulana&i=stripbooks');

    $this->get(route('shopping.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('shopping.0.link', $withIsbn->shopUrl())
            ->where('shopping.0.link_label', 'Ver na Amazon'));
});

test('atualizar o preço grava a data em que foi conferido; vazio apaga os dois', function () {
    $item = ShoppingItem::factory()->create(['estimated_price_cents' => 3000, 'price_checked_at' => '2026-09-01']);

    $this->patch(route('shopping.update', $item), ['estimated_price' => '27,50'])->assertRedirect();

    $item->refresh();
    expect($item->estimated_price_cents)->toBe(2750)
        ->and($item->price_checked_at?->toDateString())->toBe('2026-10-14');

    $this->patch(route('shopping.update', $item), ['estimated_price' => '2,345'])->assertSessionHasErrors('estimated_price');
    $this->patch(route('shopping.update', $item), ['estimated_price' => ''])->assertRedirect();

    $item->refresh();
    expect($item->estimated_price_cents)->toBeNull()
        ->and($item->price_checked_at)->toBeNull();
});

test('fora do app nativo, abrir o link redireciona para ele', function () {
    $item = ShoppingItem::factory()->create(['isbn' => '9786580309313']);

    $this->post(route('shopping.open', $item), [], ['X-Inertia' => 'true'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', $item->shopUrl());
});

test('abrir uma loja específica leva à busca dela pelo ISBN', function () {
    $item = ShoppingItem::factory()->create(['isbn' => '9786580309313']);

    $this->post(route('shopping.open', $item), ['store' => 'estante_virtual'], ['X-Inertia' => 'true'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'https://www.estantevirtual.com.br/busca?q=9786580309313');

    $this->post(route('shopping.open', $item), ['store' => 'loja-inventada'])->assertSessionHasErrors('store');
});

test('cada item da lista traz a busca pronta nas lojas, por ISBN ou por título', function () {
    expect(StoreLinks::all('9786580309313', 'Torto Arado', 'Itamar')[2])->toBe([
        'key' => 'mercado_livre',
        'label' => 'Mercado Livre',
        'url' => 'https://lista.mercadolivre.com.br/9786580309313',
    ])
        ->and(StoreLinks::url('buscape', null, 'Torto Arado', 'Itamar Vieira Junior'))
        ->toBe('https://www.buscape.com.br/search?q=Torto+Arado+Itamar+Vieira+Junior')
        ->and(StoreLinks::url('mercado_livre', null, 'Dom Casmurro', 'Machado de Assis'))
        ->toBe('https://lista.mercadolivre.com.br/dom-casmurro-machado-de-assis')
        ->and(StoreLinks::url('nenhuma', '9786580309313', 'X'))->toBeNull();
});

test('recusa link que não é http', function () {
    $this->post(route('shopping.store'), [
        'title' => 'X',
        'store_type' => 'online',
        'url' => 'javascript:alert(1)',
    ])->assertSessionHasErrors('url');
});

test('cada livro da fila tem a data prevista de término, somando os anteriores', function () {
    $queue = app(QueueService::class);
    $queue->add(wantToRead(['pages' => 200]));
    $queue->add(wantToRead(['pages' => 100]));

    // Default pace of 20 pages/day: 10 days, then 5 more.
    $this->get(route('queue.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('queue.0.finishes_on', '2026-10-24')
            ->where('queue.1.finishes_on', '2026-10-29')
            ->where('pace.queue_days', 15));

    $queue->add(wantToRead(['pages' => null]));

    $this->get(route('queue.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('queue.2.finishes_on', null)
            ->where('pace.queue_days', null));
});

test('as abas de loja contam só os itens por comprar, sem o filtro atual', function () {
    ShoppingItem::factory()->count(2)->create(['store_type' => StoreType::Online]);
    ShoppingItem::factory()->create(['store_type' => StoreType::UsedBookstore]);
    ShoppingItem::factory()->create(['store_type' => StoreType::Online, 'bought_at' => now()]);

    $this->get(route('shopping.index', ['store' => 'used_bookstore']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stores.0.value', 'used_bookstore')
            ->where('stores.0.count', 1)
            ->where('stores.1.count', 0)
            ->where('stores.2.count', 2));
});

test('preço anotado há mais de 30 dias aparece para conferir', function () {
    ShoppingItem::factory()->create(['price_checked_at' => now()->subDays(31)]);
    ShoppingItem::factory()->create(['price_checked_at' => now()->subDays(5)]);

    $this->get(route('shopping.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('shopping.0.price_stale', true)
            ->where('shopping.1.price_stale', false));
});

test('começar a ler um livro tira ele da fila e reordena o resto', function () {
    $queue = app(QueueService::class);
    $first = wantToRead();
    $second = wantToRead();
    $queue->add($first);
    $queue->add($second);

    $this->patch(route('books.reading', $first), ['status' => 'reading'])->assertRedirect();

    expect(QueueItem::query()->pluck('book_id')->all())->toBe([$second->id])
        ->and(QueueItem::sole()->position)->toBe(1);
});

function estanteVirtualPage(array $products): string
{
    $state = json_encode(['Newsletter' => [], 'SearchPage' => ['parentSkus' => $products]]);

    return "<html><script>window.__INITIAL_STATE__={$state};window.__OTHER__={\"x\":1};</script></html>";
}

test('buscar preço guarda o menor preço da edição na Estante Virtual', function () {
    Http::fake(['www.estantevirtual.com.br/*' => Http::response(estanteVirtualPage([
        ['code' => 'grp-AAA-0001-000', 'name' => 'Outro livro', 'salePrice' => 500],
        ['code' => '00Z-9950-000-BK', 'name' => 'Torto arado', 'salePrice' => 4000],
    ]))]);
    $item = ShoppingItem::factory()->create(['isbn' => '9786580309313', 'estimated_price_cents' => null]);

    $this->post(route('shopping.price', $item))->assertRedirect();

    $item->refresh();
    expect($item->estimated_price_cents)->toBe(4000)
        ->and($item->price_checked_at)->not->toBeNull();
    Http::assertSent(fn (Request $request) => $request['q'] === '9786580309313');
});

test('buscar preço sem resultado ou com a página mudada mantém o preço anotado', function (string $body) {
    Http::fake(['www.estantevirtual.com.br/*' => Http::response($body)]);
    $item = ShoppingItem::factory()->create(['isbn' => '9786580309313', 'estimated_price_cents' => 3500]);

    $this->post(route('shopping.price', $item))->assertRedirect();

    expect($item->refresh()->estimated_price_cents)->toBe(3500);
})->with([
    'sem a entrada do catálogo' => [estanteVirtualPage([['code' => 'grp-AAA-0001-000', 'salePrice' => 500]])],
    'página sem estado' => ['<html>mudou tudo</html>'],
]);

test('buscar preço exige ISBN', function () {
    Http::fake();
    $item = ShoppingItem::factory()->create(['isbn' => null]);

    $this->post(route('shopping.price', $item))->assertRedirect();

    Http::assertNothingSent();
});

test('fila e compras são telas separadas, cada uma só com os seus dados', function () {
    $this->get(route('queue.index'))->assertInertia(fn (Assert $page) => $page
        ->component('queue')
        ->has('queue')
        ->missing('shopping')
        ->missing('shopping_pending'));

    $this->get(route('shopping.index'))->assertInertia(fn (Assert $page) => $page
        ->component('shopping')
        ->has('shopping')
        ->missing('queue')
        ->missing('queue_count'));
});

test('o contador de compras da barra lateral conta só o que falta comprar', function () {
    ShoppingItem::factory()->create(['bought_at' => null]);
    ShoppingItem::factory()->create(['bought_at' => now()]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('counts.shopping', 1));
});

test('item novo com ISBN já entra com o preço de referência da Estante Virtual', function () {
    Http::fake(['www.estantevirtual.com.br/*' => Http::response(estanteVirtualPage([
        ['code' => '00Z-9950-000-BK', 'name' => 'Torto arado', 'salePrice' => 4000],
    ]))]);

    $this->post(route('shopping.store'), [
        'title' => 'Torto Arado',
        'isbn' => '9786580309313',
        'store_type' => 'online',
    ])->assertRedirect();

    expect(ShoppingItem::sole()->estimated_price_cents)->toBe(4000);
});

test('preço digitado não é trocado pela busca automática', function () {
    Http::fake();

    $this->post(route('shopping.store'), [
        'title' => 'Torto Arado',
        'isbn' => '9786580309313',
        'store_type' => 'online',
        'estimated_price' => '49,90',
    ])->assertRedirect();

    expect(ShoppingItem::sole()->estimated_price_cents)->toBe(4990);
    Http::assertNothingSent();
});

test('the list searches and sorts by price, keeping bought items last', function () {
    ShoppingItem::factory()->create(['title' => 'Alfa', 'estimated_price_cents' => 3000]);
    ShoppingItem::factory()->create(['title' => 'Beta', 'estimated_price_cents' => 1000]);
    ShoppingItem::factory()->create(['title' => 'Gama', 'estimated_price_cents' => 500, 'bought_at' => now()]);

    $titles = fn (array $query) => collect($this->get(route('shopping.index', $query))->viewData('page')['props']['shopping'])->pluck('title')->all();

    expect($titles(['sort' => 'price_asc']))->toBe(['Beta', 'Alfa', 'Gama'])
        ->and($titles(['q' => 'alf']))->toBe(['Alfa']);
});

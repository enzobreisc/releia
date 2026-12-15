<?php

use App\Enums\ReadingStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\Reading;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    Carbon::setTestNow('2026-10-14 22:30:00');
});

/**
 * @return array<string, mixed>
 */
function bookPayload(array $overrides = []): array
{
    return [
        'title' => 'Torto Arado',
        'authors' => 'Itamar Vieira Junior',
        'isbn_13' => '978-65-80309-31-3',
        'publisher' => 'Todavia',
        'pages' => '280',
        'genre' => 'Romance',
        'source' => 'open_library',
        'status' => 'want_to_read',
        ...$overrides,
    ];
}

test('cadastra um livro com autores, leitura e capa', function () {
    Http::fake(['covers.openlibrary.org/*' => Http::response(str_repeat('x', 4096), 200, ['Content-Type' => 'image/jpeg'])]);

    $this->post(route('books.store'), bookPayload([
        'authors' => 'Fulana, Beltrano',
        'cover_url' => 'https://covers.openlibrary.org/b/id/12369648-L.jpg',
    ]))->assertRedirect(route('books.show', 1));

    $book = Book::with('authors', 'currentReading')->sole();

    expect($book->isbn_13)->toBe('9786580309313')
        ->and($book->isbn_10)->toBe('6580309318')
        ->and($book->authors->pluck('name')->all())->toBe(['Fulana', 'Beltrano'])
        ->and($book->currentReading?->status)->toBe(ReadingStatus::WantToRead)
        ->and($book->cover_path)->toBe('covers/1.jpg');

    Storage::disk('local')->assertExists('covers/1.jpg');
    Http::assertSent(fn ($request) => str_contains($request->url(), 'default=false'));
});

test('stores the series and volume when adding and editing a book', function () {
    Http::fake(['*' => Http::response('', 404)]);

    $this->post(route('books.store'), bookPayload(['series' => 'Duna', 'series_position' => '2']))->assertRedirect();

    $book = Book::sole();

    expect($book->series)->toBe('Duna')->and($book->series_position)->toBe(2);

    $this->patch(route('books.update', $book), [
        'title' => $book->title,
        'authors' => ['Frank Herbert'],
        'series' => 'Duna',
        'series_position' => '3',
    ])->assertRedirect();

    expect($book->refresh()->series_position)->toBe(3);
});

test('rejects a series volume outside the valid range', function () {
    $this->post(route('books.store'), bookPayload(['series' => 'Duna', 'series_position' => '0']))
        ->assertSessionHasErrors('series_position');
});

test('o cadastro não falha quando a capa não baixa', function () {
    Http::fake(['*' => Http::response('', 404)]);

    $this->post(route('books.store'), bookPayload(['cover_url' => 'https://covers.openlibrary.org/b/id/1-L.jpg']))
        ->assertRedirect();

    expect(Book::sole()->cover_path)->toBeNull();
});

test('livro adicionado como lido ganha datas de início e fim', function () {
    Http::fake(['*' => Http::response('', 404)]);

    $this->post(route('books.store'), bookPayload(['status' => 'read']))->assertRedirect();

    $reading = Reading::sole();

    expect($reading->started_at?->toDateString())->toBe('2026-10-14')
        ->and($reading->finished_at?->toDateString())->toBe('2026-10-14')
        ->and($reading->current_page)->toBe(280);
});

test('recusa ISBN repetido e ISBN inválido', function () {
    Book::factory()->create(['isbn_13' => '9786580309313']);

    $this->post(route('books.store'), bookPayload())
        ->assertSessionHasErrors(['isbn_13' => 'Esse livro já está na biblioteca.']);

    $this->post(route('books.store'), bookPayload(['isbn_13' => '123']))
        ->assertSessionHasErrors('isbn_13');
});

test('cadastro manual aceita livro sem ISBN', function () {
    $this->post(route('books.store'), ['title' => 'Caderno de receitas da vó', 'status' => 'reading'])
        ->assertRedirect();

    expect(Book::sole()->source->value)->toBe('manual');
});

test('a busca ignora acentos e procura em título, autor e ISBN', function (string $term) {
    Book::factory()->withAuthors(['Euclides da Cunha'])->create(['title' => 'Os Sertões', 'isbn_13' => '9788535933390']);
    Book::factory()->withAuthors(['Outra Pessoa'])->create(['title' => 'Outro livro']);

    $this->get(route('library.index', ['q' => $term]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('books', 1)
            ->where('books.0.title', 'Os Sertões'));
})->with(['sertoes', 'SERTÕES', 'euclides', 'cunha sert', '9788535933390']);

test('estante e contagens usam só a leitura mais recente', function () {
    $reread = Book::factory()->create(['title' => 'Relido']);
    $reread->readings()->create(['status' => ReadingStatus::Read]);
    $reread->readings()->create(['status' => ReadingStatus::Reading]);
    Book::factory()->onShelf(ReadingStatus::Read)->create(['title' => 'Só lido']);

    $this->get(route('library.index', ['shelf' => 'read']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('books', 1)
            ->where('books.0.title', 'Só lido')
            ->where('shelves.0.count', 2)
            ->where('shelves.1', ['value' => 'reading', 'label' => 'Lendo', 'count' => 1])
            ->where('shelves.3', ['value' => 'read', 'label' => 'Lidos', 'count' => 1]));
});

test('filtra por gênero e ordena por nota', function () {
    Book::factory()->create(['title' => 'Sem nota', 'genre' => 'Romance'])->readings()->create(['status' => ReadingStatus::Read]);
    Book::factory()->create(['title' => 'Nota 3', 'genre' => 'Romance'])->readings()->create(['status' => ReadingStatus::Read, 'rating' => 3]);
    Book::factory()->create(['title' => 'Nota 5', 'genre' => 'Romance'])->readings()->create(['status' => ReadingStatus::Read, 'rating' => 5]);
    Book::factory()->create(['title' => 'Outro gênero', 'genre' => 'História']);

    $this->get(route('library.index', ['genre' => 'Romance', 'sort' => 'rating']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('books.0.title', 'Nota 5')
            ->where('books.1.title', 'Nota 3')
            ->where('books.2.title', 'Sem nota')
            ->has('books', 3));
});

test('mudar de estante atualiza as datas da leitura', function () {
    $book = Book::factory()->onShelf(ReadingStatus::WantToRead)->create();

    $this->patch(route('books.reading', $book), ['status' => 'reading'])->assertRedirect();
    expect($book->currentReading()->first()?->started_at?->toDateString())->toBe('2026-10-14');

    Carbon::setTestNow('2026-10-20 08:00:00');
    $this->patch(route('books.reading', $book), ['status' => 'read']);

    $reading = $book->currentReading()->first();
    expect($reading?->started_at?->toDateString())->toBe('2026-10-14')
        ->and($reading?->finished_at?->toDateString())->toBe('2026-10-20');
});

test('salva nota e resenha sem mexer na estante', function () {
    $book = Book::factory()->onShelf(ReadingStatus::Read)->create();

    $this->patch(route('books.reading', $book), ['rating' => 4])->assertRedirect();
    $this->patch(route('books.reading', $book), ['review' => '  Muito bom.  ']);

    $reading = $book->currentReading()->first();
    expect($reading?->rating)->toBe(4)
        ->and($reading?->review)->toBe('Muito bom.')
        ->and($reading?->status)->toBe(ReadingStatus::Read);

    $this->patch(route('books.reading', $book), ['rating' => 9])->assertSessionHasErrors('rating');
});

test('detalhe mostra o livro e a capa é servida do disco local', function () {
    $book = Book::factory()->withAuthors(['Machado de Assis'])->create(['title' => 'Dom Casmurro', 'cover_path' => 'covers/1.jpg']);
    Storage::disk('local')->put('covers/1.jpg', 'imagem');

    $this->get(route('books.show', $book))
        ->assertInertia(fn (Assert $page) => $page
            ->component('book')
            ->where('book.title', 'Dom Casmurro')
            ->where('book.authors', 'Machado de Assis')
            ->where('slug', 'dom-casmurro')
            ->where('book.cover_url', fn (string $url) => str_starts_with($url, '/library/'.$book->id.'/cover')));

    $this->get(route('books.cover', $book))->assertOk();
});

test('detalhe expõe a URL da lombada só quando há foto', function () {
    $book = Book::factory()->create();

    $this->get(route('books.show', $book))
        ->assertInertia(fn (Assert $page) => $page
            ->where('book.spine_url', null));

    $book->update(['spine_path' => "spines/{$book->id}.webp", 'spine_version' => 3]);

    $this->get(route('books.show', $book))
        ->assertInertia(fn (Assert $page) => $page
            ->where('book.spine_url', route('spines.show', $book, absolute: false).'?v=3'));
});

test('remover apaga o livro, as leituras e a capa', function () {
    $book = Book::factory()->onShelf(ReadingStatus::Read)->create(['cover_path' => 'covers/1.jpg']);
    Storage::disk('local')->put('covers/1.jpg', 'imagem');

    $this->delete(route('books.destroy', $book))->assertRedirect(route('library.index'));

    expect(Book::count())->toBe(0)->and(Reading::count())->toBe(0);
    Storage::disk('local')->assertMissing('covers/1.jpg');
});

test('resultados de busca marcam o que já está na biblioteca', function () {
    Http::fake([
        'openlibrary.org/search.json*' => apiFixture('open-library/search-torto-arado.json'),
        'www.googleapis.com/*' => Http::response([], 429),
    ]);
    $book = Book::factory()->create(['isbn_13' => '9786580309313']);

    $this->get(route('books.create', ['q' => 'torto arado']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('add-book')
            ->where('results.0.title', 'Torto Arado')
            ->where('results.0.library_id', $book->id));
});

test('a contagem de livros vai para a barra lateral', function () {
    Book::factory()->count(3)->create();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('counts.books', 3));
});

test('lista as edições de uma obra marcando as que já estão na biblioteca', function () {
    Http::fake([
        'openlibrary.org/search.json*' => apiFixture('open-library/search-dom-casmurro.json'),
        'www.googleapis.com/*' => Http::response([], 429),
        'openlibrary.org/works/OL1003040W/editions.json*' => apiFixture('open-library/editions-OL1003040W.json'),
    ]);
    $book = Book::factory()->create(['isbn_13' => '9788582850350']);

    $this->get(route('books.create', ['q' => 'dom casmurro', 'work' => 'OL1003040W', 'publisher' => 'penguin']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('editions.work_key', 'OL1003040W')
            ->where('editions.items', fn ($items) => collect($items)->contains(
                fn ($item) => $item['isbn_13'] === '9788582850350' && $item['library_id'] === $book->id,
            ) && collect($items)->every(fn ($item) => str_contains(strtolower((string) $item['publisher']), 'penguin'))));
});

test('sem capa na fonte, baixa a capa pelo ISBN', function () {
    Storage::fake('local');
    Http::fake([
        'covers.openlibrary.org/*' => Http::response('', 404),
        'm.media-amazon.com/images/P/6580309318.01.*' => Http::response(str_repeat('x', 4096), 200, ['Content-Type' => 'image/jpeg']),
    ]);

    $this->post(route('books.store'), bookPayload(['cover_url' => '']))->assertRedirect();

    expect(Book::sole()->cover_path)->not->toBeNull();
    Storage::disk('local')->assertExists(Book::sole()->cover_path);
});

test('acha a capa pelo link de um produto da Amazon', function () {
    Http::fake(['m.media-amazon.com/images/P/6586460018.01.*' => Http::response(str_repeat('x', 4096), 200, ['Content-Type' => 'image/jpeg'])]);

    $this->getJson(route('books.amazonCover', ['url' => 'https://www.amazon.com.br/Luta-pela-Floresta/dp/6586460018/ref=sr_1_1?crid=x']))
        ->assertOk()
        ->assertJson(['cover_url' => 'https://m.media-amazon.com/images/P/6586460018.01._SCLZZZZZZZ_.jpg']);
});

test('aceita o ASIN de e-book e recusa link que não é da Amazon nem de produto', function () {
    Http::fake(['m.media-amazon.com/images/P/B08J5F3G18.01.*' => Http::response(str_repeat('x', 4096), 200, ['Content-Type' => 'image/jpeg'])]);

    $this->getJson(route('books.amazonCover', ['url' => 'https://www.amazon.com.br/dp/B08J5F3G18']))->assertOk();
    $this->getJson(route('books.amazonCover', ['url' => 'https://www.amazon.com.br/s?k=livro']))->assertStatus(422);
    $this->getJson(route('books.amazonCover', ['url' => 'https://outrosite.com/dp/6586460018']))->assertStatus(422);
});

test('avisa quando a Amazon não tem a capa', function () {
    Http::fake(['m.media-amazon.com/*' => Http::response(str_repeat('x', 43), 200, ['Content-Type' => 'image/gif'])]);

    $this->getJson(route('books.amazonCover', ['url' => 'https://www.amazon.com.br/dp/B0BSCQ4RP1']))
        ->assertStatus(422)
        ->assertJsonPath('message', 'A Amazon não tem capa para esse produto.');
});

test('a biblioteca envia os dados da lombada', function () {
    Book::factory()->withAuthors(['Clarice Lispector'])->create(['pages' => 120, 'published_year' => 1977]);

    $this->get(route('library.index'))->assertInertia(fn ($page) => $page
        ->where('books.0.author', 'Clarice Lispector')
        ->where('books.0.pages', 120));
});

test('autor escrito com outro acento ou caixa reaproveita o autor existente', function () {
    $existing = Book::factory()->withAuthors(['Fiódor Dostoiévski'])->create()->authors->sole();

    $this->post(route('books.store'), bookPayload(['title' => 'Noites Brancas', 'isbn_13' => null, 'authors' => 'fiodor dostoievski']))
        ->assertRedirect();

    expect(Author::query()->count())->toBe(1)
        ->and(Book::query()->where('title', 'Noites Brancas')->sole()->authors->sole()->id)->toBe($existing->id);
});

test('editar tirando um autor remove só ele', function () {
    $book = Book::factory()->withAuthors(['Marco Aurélio Antonino', 'Aldo Dinucci', 'Ana Souza'])->create();

    $this->patch(route('books.update', $book), [
        'title' => $book->title,
        'authors' => ['Marco Aurélio Antonino', 'Ana Souza'],
    ])->assertRedirect();

    expect($book->refresh()->authors->pluck('name')->all())->toBe(['Marco Aurélio Antonino', 'Ana Souza']);
});

test('o detalhe do livro manda os autores um a um, sem juntar por vírgula', function () {
    $book = Book::factory()->withAuthors(['Silva, João', 'Ana Souza'])->create();

    $this->get(route('books.show', $book))->assertInertia(fn ($page) => $page
        ->where('book.author_links.0.name', 'Silva, João')
        ->where('book.author_links.1.name', 'Ana Souza'));
});

test('adicionar livro lista os últimos livros adicionados só quando não há busca', function () {
    $older = Book::factory()->create(['title' => 'Antigo']);
    $newest = Book::factory()->create(['title' => 'Recente']);

    $this->get(route('books.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('recent.0.id', $newest->id)
            ->where('recent.1.id', $older->id));

    Http::fake(['*' => Http::response([], 200)]);

    $this->get(route('books.create', ['q' => 'qualquer']))
        ->assertInertia(fn (Assert $page) => $page->where('recent', []));
});

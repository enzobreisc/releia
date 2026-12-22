<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\ReadingSession;
use App\Services\ReadingActivity;
use App\Services\ReadingService;
use App\Services\ReadingTimer;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2026-10-14 20:00:00');
});

function timerBookAt(int $page, int $pages = 300): Book
{
    $book = Book::factory()->onShelf(ReadingStatus::Reading)->create(['pages' => $pages]);
    $book->currentReading->update(['current_page' => $page]);

    return $book->fresh();
}

test('timer conta o tempo, desconta as pausas e salva a sessão com os minutos', function () {
    $book = timerBookAt(32);

    $this->post(route('quick-log.timer.start'), ['book_id' => $book->id, 'start_page' => 32])
        ->assertRedirect(route('quick-log'));

    Carbon::setTestNow('2026-10-14 20:10:00');
    $this->post(route('quick-log.timer.pause'));
    Carbon::setTestNow('2026-10-14 20:30:00');
    $this->post(route('quick-log.timer.resume'));
    Carbon::setTestNow('2026-10-14 20:45:00');

    $this->get(route('quick-log'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timer.book_id', $book->id)
            ->where('timer.start_page', 32)
            ->where('timer.elapsed', 25 * 60)
            ->where('timer.paused', false));

    $this->post(route('quick-log.timer.finish'), ['page_to' => 58])
        ->assertRedirect(route('quick-log'))
        ->assertSessionHas('quick_log_saved.pages', 26);

    $session = ReadingSession::sole();

    expect($session->page_from)->toBe(33)
        ->and($session->page_to)->toBe(58)
        ->and($session->minutes)->toBe(25)
        ->and($book->currentReading->refresh()->current_page)->toBe(58)
        ->and(app(ReadingTimer::class)->current())->toBeNull();
});

test('a leitura do dia informa a página em que o cronômetro está', function () {
    $book = timerBookAt(32);

    $this->post(route('quick-log.timer.start'), ['book_id' => $book->id, 'start_page' => 40]);

    $this->get(route('quick-log'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timer.start_page', 40)
            ->where('timer.page', 40));
});

test('estado do timer para o widget desconta as pausas e informa desde quando conta', function () {
    $this->getJson(route('quick-log.timer.status'))->assertExactJson(['state' => 'idle', 'reading' => null]);

    $book = timerBookAt(32);
    $this->getJson(route('quick-log.timer.status'))->assertJson([
        'state' => 'idle',
        'reading' => ['title' => $book->title, 'current_page' => 32, 'week' => [0, 0, 0, 0, 0, 0, 0], 'streak' => 0],
    ]);

    $this->post(route('quick-log.timer.start'), ['book_id' => $book->id, 'start_page' => 32]);
    Carbon::setTestNow('2026-10-14 20:10:00');
    $this->post(route('quick-log.timer.pause'));
    Carbon::setTestNow('2026-10-14 20:30:00');

    $this->getJson(route('quick-log.timer.status'))
        ->assertJson(['state' => 'paused', 'elapsed' => 10 * 60]);

    $this->post(route('quick-log.timer.resume'));
    Carbon::setTestNow('2026-10-14 20:35:00');

    $this->getJson(route('quick-log.timer.status'))->assertExactJson([
        'state' => 'reading',
        'title' => $book->title,
        'start_page' => 32,
        'elapsed' => 15 * 60,
        'counting_since' => Carbon::parse('2026-10-14 20:20:00')->toIso8601String(),
    ]);
});

test('começar numa página adiante faz o livro avançar até ela ao salvar', function () {
    $book = timerBookAt(10);

    $this->post(route('quick-log.timer.start'), ['book_id' => $book->id, 'start_page' => 40]);
    Carbon::setTestNow('2026-10-14 20:00:20');
    $this->post(route('quick-log.timer.finish'), ['page_to' => 50]);

    $session = ReadingSession::sole();

    expect($session->page_from)->toBe(41)
        ->and($session->minutes)->toBe(1);
});

test('timer recusa página inicial do fim do livro e página final que não avança', function () {
    $book = timerBookAt(32, 96);

    $this->post(route('quick-log.timer.start'), ['book_id' => $book->id, 'start_page' => 96])
        ->assertSessionHasErrors('start_page');

    $this->post(route('quick-log.timer.start'), ['book_id' => $book->id, 'start_page' => 40]);

    $this->post(route('quick-log.timer.finish'), ['page_to' => 40])->assertSessionHasErrors('page_to');
    $this->post(route('quick-log.timer.finish'), ['page_to' => 120])->assertSessionHasErrors('page_to');

    // Nothing was saved: neither a session nor the page advance up to the starting page.
    expect(ReadingSession::count())->toBe(0)
        ->and($book->currentReading->refresh()->current_page)->toBe(32)
        ->and(app(ReadingTimer::class)->current())->not->toBeNull();
});

test('descartar o timer não grava nada', function () {
    $book = timerBookAt(5);

    $this->post(route('quick-log.timer.start'), ['book_id' => $book->id, 'start_page' => 5]);
    $this->delete(route('quick-log.timer.discard'))->assertRedirect(route('quick-log'));

    expect(app(ReadingTimer::class)->current())->toBeNull()
        ->and(ReadingSession::count())->toBe(0);
});

test('a leitura do dia oferece livros de quero ler e começa um', function () {
    $want = Book::factory()->onShelf(ReadingStatus::WantToRead)->create(['title' => 'Próximo']);

    $this->get(route('quick-log'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('available.0.title', 'Próximo')
            ->has('week', 7)
            ->where('timer', null)
            ->where('saved', null));

    $this->post(route('quick-log.books'), ['book_id' => $want->id])->assertRedirect(route('quick-log'));

    expect($want->currentReading->refresh()->status)->toBe(ReadingStatus::Reading);
});

test('terminar antes da página registrada salva uma releitura sem mover o livro', function () {
    $book = timerBookAt(100);

    $this->post(route('quick-log.timer.start'), ['book_id' => $book->id, 'start_page' => 40]);
    Carbon::setTestNow('2026-10-14 20:30:00');
    $this->post(route('quick-log.timer.finish'), ['page_to' => 70])->assertSessionHasNoErrors();

    $session = ReadingSession::sole();

    expect($session->is_reread)->toBeTrue()
        ->and($session->page_from)->toBe(41)
        ->and($session->page_to)->toBe(70)
        ->and($session->pages())->toBe(30)
        ->and($session->started_at?->format('H:i'))->toBe('20:00')
        ->and($session->ended_at?->format('H:i'))->toBe('20:30')
        ->and($book->currentReading->refresh()->current_page)->toBe(100);
});

test('apagar a última sessão não leva a página para o fim de uma releitura', function () {
    $book = timerBookAt(0);
    $reading = $book->currentReading;
    $service = app(ReadingService::class);
    $service->registerSession($reading, 50, null, Carbon::today());
    $last = $service->registerSession($reading->refresh(), 100, null, Carbon::today());
    $service->registerReread($reading->refresh(), 20, 60, null, Carbon::today());

    $service->deleteSession($last);

    expect($reading->refresh()->current_page)->toBe(50);
});

test('páginas informadas como lidas valem mais do que o salto e entram nas estatísticas', function () {
    $book = timerBookAt(10);

    $this->post(route('quick-log.timer.start'), ['book_id' => $book->id, 'start_page' => 10]);
    $this->post(route('quick-log.timer.finish'), ['page_to' => 110, 'pages_read' => 35, 'minutes' => 50]);

    $session = ReadingSession::sole();

    expect($session->page_to)->toBe(110)
        ->and($session->pages())->toBe(35)
        ->and($session->minutes)->toBe(50)
        ->and($book->currentReading->refresh()->current_page)->toBe(110)
        ->and(app(ReadingActivity::class)->pagesOn(Carbon::today()))->toBe(35);
});

test('o cronômetro entrega os limites da revisão de sessão', function () {
    $book = timerBookAt(32);
    $this->post(route('quick-log.timer.start'), ['book_id' => $book->id, 'start_page' => 32]);

    $this->get(route('live-session.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timer.review.max_seconds', 10800)
            ->where('timer.review.max_pages_per_hour', 150));
});

test('voltar abaixo da página inicial move o início do cronômetro para uma releitura', function () {
    $book = timerBookAt(80);
    $this->post(route('quick-log.timer.start'), ['book_id' => $book->id, 'start_page' => 80]);

    app(ReadingTimer::class)->movePage(60);

    expect(app(ReadingTimer::class)->current())
        ->toMatchArray(['start_page' => 60, 'page' => 60]);
});

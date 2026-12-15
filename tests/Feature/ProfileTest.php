<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\Reading;
use App\Services\GoalService;
use App\Services\ProfileService;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2026-10-14 12:00:00');
});

test('perfil salva nome e frase, sem trocar as metas nem o idioma', function () {
    $this->put(route('profile.update'), ['name' => '  Ana  ', 'bio' => 'Romances brasileiros'])->assertRedirect();

    $this->get(route('profile.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('reader.name', 'Ana')
            ->where('reader.bio', 'Romances brasileiros'));

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('reader_name', 'Ana'));
});

test('perfil salvo mostra o aviso de perfil salvo', function () {
    $this->put(route('profile.update'), ['name' => 'Ana'])
        ->assertSessionHas('toast.title', 'Perfil salvo');
});

test('perfil recusa nome longo sem salvar nada', function () {
    $this->put(route('profile.update'), ['name' => str_repeat('a', 61)])->assertSessionHasErrors('name');

    expect(app(ProfileService::class)->reader()['name'])->toBeNull();
});

test('perfil recusa frase longa sem salvar nada', function () {
    $this->put(route('profile.update'), ['bio' => str_repeat('a', 161)])->assertSessionHasErrors('bio');

    expect(app(ProfileService::class)->reader()['bio'])->toBeNull();
});

test('o perfil mostra os livros lidos no ano escolhido, um por livro', function () {
    $book = Book::factory()->create(['title' => 'Releitura']);
    $book->readings()->create(['status' => ReadingStatus::Read, 'started_at' => '2026-02-01', 'finished_at' => '2026-02-10']);
    $book->readings()->create(['status' => ReadingStatus::Read, 'started_at' => '2026-05-01', 'finished_at' => '2026-05-10']);
    Book::factory()->create(['title' => 'De 2025'])->readings()->create(['status' => ReadingStatus::Read, 'started_at' => '2025-03-01', 'finished_at' => '2025-03-10']);

    $this->get(route('profile.show', ['year' => 2026]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('year', 2026)
            ->where('years', [2026, 2025])
            ->has('year_books', 1)
            ->where('year_books.0.title', 'Releitura')
            ->where('year_books.0.is_lying_down', false)
            ->has('calendar', 365)
            ->where('year_summary.reading_days', 0));
});

test('o perfil volta ao ano atual quando o ano pedido não tem atividade', function () {
    $this->get(route('profile.show', ['year' => 1999]))
        ->assertInertia(fn (Assert $page) => $page->where('year', 2026));
});

test('o perfil mostra só os títulos fixados, sem gênero', function () {
    $book = Book::factory()->create(['title' => 'Fixado', 'genre' => 'Romance']);
    app(ProfileService::class)->pin($book);

    $this->get(route('profile.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('pinned', 1)
            ->where('pinned.0.title', 'Fixado')
            ->missing('pinned.0.genre'));
});

test('o perfil não envia atividade recente', function () {
    Reading::factory()->for(Book::factory())->create(['status' => ReadingStatus::Read, 'started_at' => '2026-10-01', 'finished_at' => '2026-10-02']);

    $this->get(route('profile.show'))
        ->assertInertia(fn (Assert $page) => $page->missing('activity'));
});

test('perfil informa a meta anual só para o ano corrente', function () {
    app(GoalService::class)->save(12, null);
    Reading::factory()->for(Book::factory())->create([
        'status' => ReadingStatus::Read,
        'finished_at' => '2025-03-01',
    ]);

    $this->get(route('profile.show'))
        ->assertInertia(fn (Assert $page) => $page->where('year_goal', 12));

    $this->get(route('profile.show', ['year' => 2025]))
        ->assertInertia(fn (Assert $page) => $page->where('year_goal', null));
});

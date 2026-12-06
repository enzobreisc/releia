<?php

use App\Enums\Locale;
use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\Setting;
use App\Services\GoalService;
use App\Services\ProfileService;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2026-10-14 12:00:00');
});

/** @return array<string, mixed> */
function profileForm(array $overrides = []): array
{
    return [
        'name' => '  Ana  ',
        'bio' => 'Romances brasileiros',
        'yearly_goal' => '30',
        'daily_goal' => '20',
        'locale' => 'pt_BR',
        ...$overrides,
    ];
}

test('perfil salva nome, frase, metas e idioma, e o nome aparece no Início', function () {
    $this->put(route('profile.update'), profileForm())->assertRedirect();

    $this->get(route('profile.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('reader.name', 'Ana')
            ->where('reader.bio', 'Romances brasileiros')
            ->where('goals.yearly', 30)
            ->where('goals.daily', 20));

    expect(Setting::get(Locale::SETTING))->toBe('pt_BR');

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('reader_name', 'Ana'));
});

test('perfil com metas vazias limpa as metas salvas', function () {
    app(GoalService::class)->save(30, 20);

    $this->put(route('profile.update'), profileForm(['yearly_goal' => '', 'daily_goal' => null]))->assertRedirect();

    expect(app(GoalService::class)->yearly())->toBeNull()
        ->and(app(GoalService::class)->daily())->toBeNull();
});

test('perfil aplica o idioma salvo e avisa no idioma escolhido', function () {
    $this->put(route('profile.update'), profileForm(['locale' => 'en']))
        ->assertSessionHas('toast.title', 'Profile saved');

    expect(Setting::get(Locale::SETTING))->toBe('en');
});

test('perfil recusa metas fora do intervalo', function (array $goals, string $field) {
    $this->put(route('profile.update'), profileForm($goals))->assertSessionHasErrors($field);

    expect(app(GoalService::class)->yearly())->toBeNull()
        ->and(app(GoalService::class)->daily())->toBeNull();
})->with([
    'yearly goal of zero' => [['yearly_goal' => '0'], 'yearly_goal'],
    'yearly goal above 999' => [['yearly_goal' => '1000'], 'yearly_goal'],
    'daily goal of zero' => [['daily_goal' => '0'], 'daily_goal'],
    'daily goal above 2000' => [['daily_goal' => '2001'], 'daily_goal'],
]);

test('perfil exige um idioma válido', function () {
    $this->put(route('profile.update'), profileForm(['locale' => 'fr']))->assertSessionHasErrors('locale');

    expect(Setting::get(Locale::SETTING))->toBeNull();
});

test('perfil diz qual idioma aceita, e que o idioma é obrigatório', function () {
    $this->put(route('profile.update'), profileForm(['locale' => 'fr']))
        ->assertSessionHasErrors(['locale' => 'Escolha um idioma da lista.']);

    $this->put(route('profile.update'), profileForm(['locale' => '']))
        ->assertSessionHasErrors(['locale' => 'Escolha um idioma.']);
});

test('perfil recusa nome longo sem salvar nada', function () {
    $this->put(route('profile.update'), profileForm(['name' => str_repeat('a', 61)]))->assertSessionHasErrors('name');

    expect(app(ProfileService::class)->reader()['name'])->toBeNull();
});

test('atividade agrupa os livros adicionados no mesmo dia', function () {
    Carbon::setTestNow('2026-10-10 09:00:00');
    Book::factory()->count(3)->create()->each(fn (Book $book) => $book->readings()->create(['status' => ReadingStatus::Reading, 'started_at' => '2026-10-10']));

    $added = collect(app(ProfileService::class)->recentActivity())->where('type', 'added');

    expect($added)->toHaveCount(1)
        ->and($added->first())->toMatchArray([
            'date' => '2026-10-10',
            'count' => 3,
            'book_id' => null,
            'title' => null,
        ]);
});

test('atividade de um único livro adicionado no dia traz o livro', function () {
    $book = Book::factory()->create(['title' => 'Sozinho']);
    $book->readings()->create(['status' => ReadingStatus::Reading, 'started_at' => '2026-10-10']);

    expect(collect(app(ProfileService::class)->recentActivity())->where('type', 'added')->first())
        ->toMatchArray(['count' => 1, 'book_id' => $book->id, 'title' => 'Sozinho']);
});

test('atividade soma as sessões do mesmo livro no mesmo dia', function () {
    $reading = Book::factory()->create(['title' => 'Sessões'])->readings()->create(['status' => ReadingStatus::Reading, 'started_at' => '2026-10-01']);
    $reading->sessions()->create(['read_on' => '2026-10-14', 'page_from' => 1, 'page_to' => 10]);
    $reading->sessions()->create(['read_on' => '2026-10-14', 'page_from' => 11, 'page_to' => 25]);

    $sessions = collect(app(ProfileService::class)->recentActivity())->where('type', 'session');

    expect($sessions)->toHaveCount(1)
        ->and($sessions->first())->toMatchArray(['title' => 'Sessões', 'date' => '2026-10-14', 'pages' => 25]);
});

test('atividade mostra no máximo cinco eventos, os mais recentes primeiro', function () {
    foreach (range(1, 7) as $day) {
        Book::factory()->create()->readings()->create([
            'status' => ReadingStatus::Read,
            'started_at' => "2026-10-0{$day}",
            'finished_at' => "2026-10-0{$day}",
        ]);
    }

    $dates = collect(app(ProfileService::class)->recentActivity())->pluck('date')->all();

    expect($dates)->toHaveCount(ProfileService::ACTIVITY_LIMIT)
        // The seven books were all added today, so that day is one event ahead of the finished books.
        ->and($dates)->toBe(['2026-10-14', '2026-10-07', '2026-10-06', '2026-10-05', '2026-10-04']);
});

test('activity leaves out a queued reread until it starts', function () {
    $book = Book::factory()->create(['title' => 'Releitura']);
    $book->readings()->create(['status' => ReadingStatus::Read, 'started_at' => '2026-09-01', 'finished_at' => '2026-09-10']);
    $book->readings()->create(['status' => ReadingStatus::WantToRead]);

    expect(collect(app(ProfileService::class)->recentActivity())->pluck('type')->all())
        ->toBe(['added', 'finished']);
});

test('activity dates a started reread by when it started, not when it was queued', function () {
    $book = Book::factory()->create(['title' => 'Releitura']);
    $book->readings()->create(['status' => ReadingStatus::Read, 'started_at' => '2026-09-01', 'finished_at' => '2026-09-10']);
    $book->readings()->create(['status' => ReadingStatus::Reading, 'started_at' => '2026-10-03']);

    expect(collect(app(ProfileService::class)->recentActivity())->where('type', 'reread')->first())
        ->toMatchArray(['book_id' => $book->id, 'title' => 'Releitura', 'date' => '2026-10-03']);
});

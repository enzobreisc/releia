<?php

use App\Enums\Locale;
use App\Models\Setting;
use App\Services\GoalService;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2026-10-14 12:00:00');
});

/** @return array<string, mixed> */
function settingsForm(array $overrides = []): array
{
    return [
        'yearly_goal' => '30',
        'daily_goal' => '20',
        'locale' => 'pt_BR',
        ...$overrides,
    ];
}

test('ajustes salva metas e idioma, e o formulário mostra o que foi salvo', function () {
    $this->put(route('settings.update'), settingsForm())->assertRedirect();

    $this->get(route('settings.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings')
            ->where('goals.yearly', 30)
            ->where('goals.daily', 20));

    expect(Setting::get(Locale::SETTING))->toBe('pt_BR');
});

test('ajustes com metas vazias limpa as metas salvas', function () {
    app(GoalService::class)->save(30, 20);

    $this->put(route('settings.update'), settingsForm(['yearly_goal' => '', 'daily_goal' => null]))->assertRedirect();

    expect(app(GoalService::class)->yearly())->toBeNull()
        ->and(app(GoalService::class)->daily())->toBeNull();
});

test('ajustes aplica o idioma salvo e avisa no idioma escolhido', function () {
    $this->put(route('settings.update'), settingsForm(['locale' => 'en']))
        ->assertSessionHas('toast.title', 'Settings saved');

    expect(Setting::get(Locale::SETTING))->toBe('en');
});

test('ajustes recusa metas fora do intervalo sem salvar nenhuma', function (array $goals, string $field) {
    $this->put(route('settings.update'), settingsForm($goals))->assertSessionHasErrors($field);

    expect(app(GoalService::class)->yearly())->toBeNull()
        ->and(app(GoalService::class)->daily())->toBeNull();
})->with([
    'yearly goal of zero' => [['yearly_goal' => '0'], 'yearly_goal'],
    'yearly goal above 999' => [['yearly_goal' => '1000'], 'yearly_goal'],
    'daily goal of zero' => [['daily_goal' => '0'], 'daily_goal'],
    'daily goal above 2000' => [['daily_goal' => '2001'], 'daily_goal'],
]);

test('ajustes exige um idioma válido', function () {
    $this->put(route('settings.update'), settingsForm(['locale' => 'fr']))->assertSessionHasErrors('locale');

    expect(Setting::get(Locale::SETTING))->toBeNull();
});

test('ajustes diz qual idioma aceita, e que o idioma é obrigatório', function () {
    $this->put(route('settings.update'), settingsForm(['locale' => 'fr']))
        ->assertSessionHasErrors(['locale' => 'Escolha um idioma da lista.']);

    $this->put(route('settings.update'), settingsForm(['locale' => '']))
        ->assertSessionHasErrors(['locale' => 'Escolha um idioma.']);
});

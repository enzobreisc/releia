<?php

use App\Enums\AssistantQuality;
use App\Models\Setting;
use App\Services\Ai\Chat\AssistantModelChoice;
use App\Services\Ai\Chat\ChatMessage;
use App\Services\Ai\Chat\ChatModel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => test()->withoutVite());

function chooseAssistantQuality(string $quality): void
{
    test()->put(route('settings.assistant-quality.update'), ['quality' => $quality]);
}

function assertChatRequestedModel(string $model): void
{
    Http::fake(['*/api/chat' => Http::response(['message' => ['role' => 'assistant', 'content' => 'Olá']])]);

    app(ChatModel::class)->reply([ChatMessage::user('Oi')]);

    Http::assertSent(fn (Request $request) => $request['model'] === $model);
}

test('the assistant quality defaults to the standard model', function () {
    expect(app(AssistantModelChoice::class)->quality())->toBe(AssistantQuality::Standard)
        ->and(app(AssistantModelChoice::class)->modelName())->toBe(config('services.ollama.chat_model'));

    $this->get(route('settings.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('assistant_quality.value', 'standard')
            ->where('assistant_quality.model', config('services.ollama.chat_model')));
});

test('saving the high quality makes the chat use the high quality model', function () {
    chooseAssistantQuality('high');

    expect(app(AssistantModelChoice::class)->quality())->toBe(AssistantQuality::High);

    assertChatRequestedModel(config('services.ollama.high_quality_model'));
});

test('saving the standard quality brings back the standard model', function () {
    chooseAssistantQuality('high');
    chooseAssistantQuality('standard');

    assertChatRequestedModel(config('services.ollama.chat_model'));
});

test('saving the quality confirms it with a toast', function () {
    $this->from(route('settings.show'))
        ->put(route('settings.assistant-quality.update'), ['quality' => 'high'])
        ->assertRedirect(route('settings.show'))
        ->assertSessionHas('toast.title', 'Qualidade do Assistente salva');
});

test('an unknown quality is rejected and the saved choice stays', function () {
    chooseAssistantQuality('high');

    $this->put(route('settings.assistant-quality.update'), ['quality' => 'ultra'])
        ->assertSessionHasErrors('quality');

    expect(app(AssistantModelChoice::class)->quality())->toBe(AssistantQuality::High);
});

test('a stored quality that is no longer valid falls back to the standard model', function () {
    Setting::put(AssistantQuality::SETTING, 'turbo');

    expect(app(AssistantModelChoice::class)->quality())->toBe(AssistantQuality::Standard);
});

test('the standard model follows the configured model name', function () {
    config()->set('services.ollama.chat_model', 'custom-standard:1b');

    expect(app(AssistantModelChoice::class)->modelName())->toBe('custom-standard:1b');

    assertChatRequestedModel('custom-standard:1b');
});

test('the assistant page uses the chosen quality model', function () {
    chooseAssistantQuality('high');

    $this->get(route('assistant.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('model', config('services.ollama.high_quality_model')));
});

test('the settings page reports a missing model with the command to install it', function () {
    Http::fake(['*/api/show' => Http::response(['error' => 'model not found'], 404)]);
    chooseAssistantQuality('high');

    $this->get(route('settings.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('assistant_quality.pull_command', 'ollama pull '.config('services.ollama.high_quality_model'))
            ->missing('assistant_model_availability')
            ->loadDeferredProps(fn (Assert $reloaded) => $reloaded
                ->where('assistant_model_availability', 'model_missing')));
});

test('the settings page reports Ollama as unreachable when it does not answer the probe', function () {
    Http::fake(['*/api/show' => Http::response([], 500)]);

    $this->get(route('settings.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reloaded) => $reloaded
                ->where('assistant_model_availability', 'server_unreachable')));
});

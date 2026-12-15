<?php

use App\Services\Ai\Chat\ChatMessage;
use App\Services\Ai\Chat\ChatModel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => test()->withoutVite());

test('the chat and the pages use the configured model', function () {
    config()->set('services.ollama.chat_model', 'custom-model:1b');
    Http::fake(['*/api/chat' => Http::response(['message' => ['role' => 'assistant', 'content' => 'Olá']])]);

    app(ChatModel::class)->reply([ChatMessage::user('Oi')]);

    Http::assertSent(fn (Request $request) => $request['model'] === 'custom-model:1b');
    $this->get(route('assistant.index'))->assertInertia(fn (Assert $page) => $page->where('model', 'custom-model:1b'));
    $this->get(route('settings.show'))->assertInertia(fn (Assert $page) => $page->where('assistant_model', 'custom-model:1b'));
});

test('the settings page reports a missing model', function () {
    Http::fake(['*/api/show' => Http::response(['error' => 'model not found'], 404)]);

    $this->get(route('settings.show'))
        ->assertInertia(fn (Assert $page) => $page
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

<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => Http::preventStrayRequests())
    ->in('Feature');

/**
 * Real response recorded from an external API (tests/Fixtures).
 *
 * @return array<mixed>
 */
function apiFixture(string $path): array
{
    return json_decode((string) file_get_contents(__DIR__.'/Fixtures/'.$path), true);
}

/** Estante Virtual search page with the embedded state, as on the real site. */
function estanteVirtualPage(array $products): string
{
    $state = json_encode(['Newsletter' => [], 'SearchPage' => ['parentSkus' => $products]]);

    return "<html><script>window.__INITIAL_STATE__={$state};window.__OTHER__={\"x\":1};</script></html>";
}

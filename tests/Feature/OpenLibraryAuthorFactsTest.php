<?php

use App\Services\BookLookup\OpenLibraryProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

test('an author record that comes back empty skips the works search', function () {
    Http::fake(['openlibrary.org/authors/*' => Http::response([], 200)]);

    expect(app(OpenLibraryProvider::class)->authorFactsByKeys(['OL123A']))->toBeNull();

    Http::assertSentCount(1);
    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/search.json'));
});

test('an author record that exists also brings the top work and the number of works', function () {
    Http::fake([
        'openlibrary.org/authors/*' => Http::response(['name' => 'Autor de teste', 'birth_date' => '1900']),
        'openlibrary.org/search.json*' => Http::response(['numFound' => 7, 'docs' => [['title' => 'Obra principal']]]),
    ]);

    $facts = app(OpenLibraryProvider::class)->authorFactsByKeys(['OL123A']);

    expect($facts?->topWork)->toBe('Obra principal')
        ->and($facts?->workCount)->toBe(7);
    Http::assertSentCount(2);
});

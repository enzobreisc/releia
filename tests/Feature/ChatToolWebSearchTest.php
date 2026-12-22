<?php

use App\Services\Ai\Chat\Tools\ToolArguments;
use App\Services\Ai\Chat\Tools\WebSearchTool;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function webSearch(array $arguments): array
{
    return app(WebSearchTool::class)->run(new ToolArguments($arguments));
}

test('returns the top results with title, url and a short snippet', function () {
    Http::fake(['*/search*' => Http::response(['results' => [
        ['title' => 'Jabuti 2026', 'url' => 'https://example.com/jabuti', 'content' => 'O vencedor foi anunciado.'],
        ['title' => 'Outro', 'url' => 'https://example.com/outro'],
    ]])]);

    $result = webSearch(['query' => 'prêmio Jabuti 2026']);

    expect($result['results'])->toBe([
        ['title' => 'Jabuti 2026', 'url' => 'https://example.com/jabuti', 'snippet' => 'O vencedor foi anunciado.'],
        ['title' => 'Outro', 'url' => 'https://example.com/outro', 'snippet' => ''],
    ]);
});

test('asks SearXNG for JSON with the query', function () {
    Http::fake(['*/search*' => Http::response(['results' => []])]);

    webSearch(['query' => 'Copa de 2022']);

    Http::assertSent(fn (Request $request): bool => $request['q'] === 'Copa de 2022' && $request['format'] === 'json');
});

test('keeps at most five results', function () {
    $results = array_map(fn (int $number): array => ['title' => "R$number", 'url' => "https://example.com/$number"], range(1, 9));
    Http::fake(['*/search*' => Http::response(['results' => $results])]);

    expect(webSearch(['query' => 'x'])['results'])->toHaveCount(5);
});

test('skips results without a title or url', function () {
    Http::fake(['*/search*' => Http::response(['results' => [
        ['title' => 'Sem url'],
        ['url' => 'https://example.com'],
        ['title' => 'Bom', 'url' => 'https://example.com/bom'],
    ]])]);

    expect(webSearch(['query' => 'x'])['results'])->toHaveCount(1);
});

test('says the search is unavailable when SearXNG does not answer', function () {
    Http::fake(['*/search*' => Http::response('', 500)]);

    $result = webSearch(['query' => 'x']);

    expect($result['results'])->toBe([])
        ->and($result['say'])->toBe('Não consegui pesquisar na web agora.');
});

test('asks for a query when none is given', function () {
    expect(webSearch([]))->toBe(['error' => 'Informe o que pesquisar.']);
});

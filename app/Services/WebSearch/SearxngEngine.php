<?php

namespace App\Services\WebSearch;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class SearxngEngine implements WebSearchEngine
{
    private const MAX_RESULTS = 5;

    private const MAX_SNIPPET_LENGTH = 300;

    public function __construct(
        private readonly string $baseUrl,
        private readonly int $timeoutSeconds,
    ) {}

    public function search(string $query): array
    {
        try {
            $response = Http::timeout($this->timeoutSeconds)
                ->acceptJson()
                ->get(rtrim($this->baseUrl, '/').'/search', ['q' => $query, 'format' => 'json']);
        } catch (ConnectionException $exception) {
            throw new WebSearchUnavailable($exception->getMessage(), previous: $exception);
        }

        if ($response->failed()) {
            throw new WebSearchUnavailable('SearXNG answered '.$response->status());
        }

        $results = $response->json('results');

        return is_array($results) ? $this->resultsFrom($results) : [];
    }

    /**
     * @param  array<mixed>  $results
     * @return list<WebSearchResult>
     */
    private function resultsFrom(array $results): array
    {
        $found = [];

        foreach ($results as $result) {
            if (! is_array($result) || ! is_string($result['title'] ?? null) || ! is_string($result['url'] ?? null)) {
                continue;
            }

            $found[] = new WebSearchResult(
                $result['title'],
                $result['url'],
                Str::limit(is_string($result['content'] ?? null) ? $result['content'] : '', self::MAX_SNIPPET_LENGTH),
            );

            if (count($found) === self::MAX_RESULTS) {
                break;
            }
        }

        return $found;
    }
}

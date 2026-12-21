<?php

namespace App\Services\WebSearch;

interface WebSearchEngine
{
    /**
     * @return list<WebSearchResult>
     *
     * @throws WebSearchUnavailable
     */
    public function search(string $query): array;
}

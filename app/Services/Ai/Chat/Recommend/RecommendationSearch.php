<?php

namespace App\Services\Ai\Chat\Recommend;

/** One provider search: by author name, or by a genre used as the free-text query. */
final readonly class RecommendationSearch
{
    private function __construct(
        public ?string $author,
        public ?string $genre,
    ) {}

    public static function byAuthor(string $author): self
    {
        return new self($author, null);
    }

    public static function byGenre(string $genre): self
    {
        return new self(null, $genre);
    }
}

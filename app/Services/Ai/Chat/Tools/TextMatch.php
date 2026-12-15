<?php

namespace App\Services\Ai\Chat\Tools;

use App\Models\Author;
use App\Models\Book;

/** Accent- and case-insensitive "contains", on the values as they are stored. */
final class TextMatch
{
    /** Near misses are only worth suggesting from this similarity up; a lower one is a different name. */
    private const SUGGESTION_SIMILARITY = 0.6;

    private const SUGGESTION_LIMIT = 3;

    public static function contains(string $text, string $term): bool
    {
        return str_contains(Book::normalizeSearch($text), Book::normalizeSearch($term));
    }

    /** Whole title, or the part before its subtitle: "Sapiens" names "Sapiens: Uma breve história da humanidade". */
    public static function namesBookTitle(string $term): bool
    {
        $wanted = Book::normalizeSearch($term);

        return Book::query()->pluck('title')->contains(function (string $title) use ($wanted): bool {
            $normalized = Book::normalizeSearch($title);

            return $normalized === $wanted || str_starts_with($normalized, $wanted.':');
        });
    }

    public static function authorMatches(string $name, string $term): bool
    {
        return self::contains($name, $term) || NameSimilarity::matches($term, $name);
    }

    /** @return list<int> */
    public static function bookIdsWithTitle(string $term): array
    {
        return array_values(Book::query()
            ->get(['id', 'title'])
            ->filter(fn (Book $book): bool => self::contains($book->title, $term))
            ->map(fn (Book $book): int => $book->id)
            ->all());
    }

    /** @return list<int> */
    public static function authorIdsNamed(string $term): array
    {
        return array_values(Author::query()
            ->get(['id', 'name'])
            ->filter(fn (Author $author): bool => self::authorMatches($author->name, $term))
            ->map(fn (Author $author): int => $author->id)
            ->all());
    }

    /**
     * Library author names closest to the term, best first, for a term that matched no author.
     *
     * @return list<string>
     */
    public static function authorNamesSimilarTo(string $term): array
    {
        return array_values(Author::query()
            ->distinct()
            ->pluck('name')
            ->map(fn (string $name): array => ['name' => $name, 'similarity' => NameSimilarity::bestSimilarity($term, $name)])
            ->filter(fn (array $candidate): bool => $candidate['similarity'] >= self::SUGGESTION_SIMILARITY)
            ->sortByDesc('similarity')
            ->take(self::SUGGESTION_LIMIT)
            ->map(fn (array $candidate): string => $candidate['name'])
            ->all());
    }

    /** @return list<string> */
    public static function genresNamed(string $term): array
    {
        $matches = [];

        foreach (Book::query()->whereNotNull('genre')->distinct()->pluck('genre') as $genre) {
            if (is_string($genre) && self::contains($genre, $term)) {
                $matches[] = $genre;
            }
        }

        return $matches;
    }
}

<?php

namespace App\Services\Ai\Chat\Tools;

use App\Models\Book;

/**
 * An exact normalized title wins over titles that merely contain the term; several candidates are ambiguous.
 */
final class TitleMatcher
{
    /**
     * @template T of object
     *
     * @param  iterable<T>  $records
     * @param  callable(T): string  $titleOf
     * @param  (callable(T): bool)|null  $accepts  narrows the chosen records (for example by author) before they are counted
     * @return TitleMatch<T>
     */
    public static function match(string $term, iterable $records, callable $titleOf, ?callable $accepts = null): TitleMatch
    {
        $candidates = collect($records)->values()->all();
        $exact = array_values(array_filter($candidates, fn (object $record): bool => self::isExact($titleOf($record), $term)));
        $chosen = $exact !== []
            ? $exact
            : array_values(array_filter($candidates, fn (object $record): bool => TextMatch::contains($titleOf($record), $term)));

        return TitleMatch::of($accepts === null ? $chosen : array_values(array_filter($chosen, $accepts)), $exact !== []);
    }

    private static function isExact(string $title, string $term): bool
    {
        return Book::normalizeSearch($title) === Book::normalizeSearch($term);
    }
}

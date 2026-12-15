<?php

namespace App\Services\Ai\Chat\Tools;

use App\Models\Book;

/**
 * Compares the words of a name typed in a request with the words of a stored name, so spellings that transliterate
 * the same name ("Dostoevsky" and "Dostoiévski") still meet.
 */
final class NameSimilarity
{
    /** "Tolstoy" and "Tolstói" differ only by a y, which transliterations write as an i. */
    private const TRANSLITERATIONS = ['y' => 'i'];

    /** A term this short is too ambiguous for a fuzzy match, so it only matches by containment. */
    private const MIN_FUZZY_LENGTH = 4;

    private const MATCH_SIMILARITY = 0.8;

    private const NON_WORD_PATTERN = '/[^a-z0-9]+/';

    /** Every word of the term needs a close word in the name. */
    public static function matches(string $term, string $name): bool
    {
        $termWords = self::wordsOf($term);
        $nameWords = self::wordsOf($name);

        if (! self::isLongEnough($termWords)) {
            return false;
        }

        return array_all(
            $termWords,
            fn (string $termWord): bool => self::bestWordSimilarity($termWord, $nameWords) >= self::MATCH_SIMILARITY,
        );
    }

    /** The similarity of the closest pair of words, from 0 to 1. A term too short to compare scores 0. */
    public static function bestSimilarity(string $term, string $name): float
    {
        $termWords = self::wordsOf($term);

        if (! self::isLongEnough($termWords)) {
            return 0.0;
        }

        $nameWords = self::wordsOf($name);

        return max([0.0, ...array_map(
            fn (string $termWord): float => self::bestWordSimilarity($termWord, $nameWords),
            $termWords,
        )]);
    }

    /** @param  list<string>  $words */
    private static function bestWordSimilarity(string $word, array $words): float
    {
        return max([0.0, ...array_map(fn (string $other): float => self::wordSimilarity($word, $other), $words)]);
    }

    /** Normalized Levenshtein similarity: 1 for equal words, falling as the edits grow relative to the longer word. */
    private static function wordSimilarity(string $word, string $other): float
    {
        return 1 - levenshtein($word, $other) / max(strlen($word), strlen($other));
    }

    /** @param  list<string>  $words */
    private static function isLongEnough(array $words): bool
    {
        return strlen(implode('', $words)) >= self::MIN_FUZZY_LENGTH;
    }

    /** @return list<string> */
    private static function wordsOf(string $value): array
    {
        $folded = strtr(Book::normalizeSearch($value), self::TRANSLITERATIONS);

        return preg_split(self::NON_WORD_PATTERN, $folded, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
}

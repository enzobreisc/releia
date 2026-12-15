<?php

namespace App\Services\Ai\Chat\Tools;

/** What the model is told when a requested author is not in the library, with the closest library names to try. */
final class AuthorHint
{
    private const NEAR_MISS_SAY = 'Nenhum autor da biblioteca corresponde a "%s".';

    private const NEAR_MISS_NOTE = 'Se houver nomes em did_you_mean, tente um deles com search_library; senão diga que não há esse autor na biblioteca.';

    private const FAR_MISS_SAY = 'Não há esse autor na biblioteca.';

    /** @return array{did_you_mean: list<string>, say: string, note?: string} */
    public static function forMissingAuthor(string $term): array
    {
        $suggestions = TextMatch::authorNamesSimilarTo($term);

        if ($suggestions === []) {
            return ['did_you_mean' => [], 'say' => self::FAR_MISS_SAY];
        }

        return [
            'did_you_mean' => $suggestions,
            'say' => sprintf(self::NEAR_MISS_SAY, $term),
            'note' => self::NEAR_MISS_NOTE,
        ];
    }
}

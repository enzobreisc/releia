<?php

namespace App\Http\Presenters;

use App\Enums\RecommendationOrigin;
use App\Models\Recommendation;
use App\Services\Recommendation\AuthorNameMatch;
use App\Services\Recommendation\AuthorNames;

final class RecommendationPresenter
{
    /**
     * @return array{id: int, title: string, authors: string, cover_url: string|null, reason: string, pages: int|null, based_on: string|null, origin: string|null, has_editions: bool}
     */
    public static function card(Recommendation $recommendation): array
    {
        return [
            'id' => $recommendation->id,
            'title' => $recommendation->title,
            'authors' => $recommendation->author ?? '',
            'cover_url' => $recommendation->cover_url,
            'reason' => $recommendation->reason,
            'pages' => $recommendation->pages,
            'based_on' => $recommendation->basedOn?->title,
            'origin' => self::originOf($recommendation),
            // Older suggestions have no work_key, but an ISBN still lets the editions be found on demand.
            'has_editions' => $recommendation->work_key !== null || $recommendation->isbn_13 !== null,
        ];
    }

    private static function originOf(Recommendation $recommendation): ?string
    {
        if ($recommendation->origin === RecommendationOrigin::Assistant) {
            return 'assistant';
        }

        return self::sharesAuthorWithBasedOn($recommendation) ? 'same_author' : null;
    }

    private static function sharesAuthorWithBasedOn(Recommendation $recommendation): bool
    {
        $basedOn = $recommendation->basedOn;

        if ($basedOn === null) {
            return false;
        }

        $basedOnAuthors = array_values($basedOn->authors->pluck('name')->all());

        return array_any(
            AuthorNames::split($recommendation->author),
            fn (string $author): bool => AuthorNameMatch::matchesAny($author, $basedOnAuthors),
        );
    }
}

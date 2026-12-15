<?php

namespace App\Services\Ai\Chat\Recommend;

use App\Services\Ai\Chat\Taste\TasteProfile;

/** Orders the candidates by taste score, keeping at most a few books per author so one author does not fill the list. */
final class RecommendationRanker
{
    private const MAX_PER_AUTHOR = 3;

    public function __construct(private readonly BookScorer $scorer = new BookScorer) {}

    /**
     * @param  list<SearchedBook>  $candidates
     * @return list<Recommendation>
     */
    public function rank(array $candidates, TasteProfile $profile): array
    {
        $scored = [];

        foreach ($candidates as $candidate) {
            $recommendation = $this->scorer->score($candidate, $profile);

            if ($recommendation !== null) {
                $scored[] = $recommendation;
            }
        }

        usort($scored, self::bestFirst(...));

        return $this->limitPerAuthor($scored);
    }

    /**
     * @param  list<Recommendation>  $ranked
     * @return list<Recommendation>
     */
    private function limitPerAuthor(array $ranked): array
    {
        $counts = [];
        $kept = [];

        foreach ($ranked as $recommendation) {
            $count = $counts[$recommendation->authorKey] ?? 0;

            if ($count < self::MAX_PER_AUTHOR) {
                $counts[$recommendation->authorKey] = $count + 1;
                $kept[] = $recommendation;
            }
        }

        return $kept;
    }

    private static function bestFirst(Recommendation $first, Recommendation $second): int
    {
        return $second->score <=> $first->score
            ?: strcmp($first->book->title, $second->book->title)
            ?: strcmp((string) $first->book->isbn13, (string) $second->book->isbn13);
    }
}

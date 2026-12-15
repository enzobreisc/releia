<?php

namespace App\Services\Ai\Chat\Tools;

use App\Services\Ai\Chat\Recommend\CandidateSearcher;
use App\Services\Ai\Chat\Recommend\Recommendation;
use App\Services\Ai\Chat\Recommend\RecommendationRanker;
use App\Services\Ai\Chat\Taste\TasteProfileBuilder;
use App\Services\Ai\Chat\ToolDefinition;

final class RecommendBooksTool implements ChatTool
{
    private const DEFAULT_LIMIT = 5;

    private const MAX_LIMIT = 8;

    private const NO_READINGS_SAY = 'Ainda não há leituras terminadas para recomendar com base no seu gosto. Posso buscar por autor ou assunto.';

    private const UNAVAILABLE_SAY = 'Não consegui consultar a Open Library agora, então não tenho livros novos para recomendar.';

    private const NONE_FOUND_SAY = 'Não encontrei livros novos para recomendar agora.';

    private const ORDER_NOTE = 'Liste os livros na ordem recebida, cada um com sua razão. Não reordene nem invente razões.';

    public function __construct(
        private readonly CandidateSearcher $searcher,
        private readonly RecommendationRanker $ranker = new RecommendationRanker,
        private readonly TasteProfileBuilder $profiles = new TasteProfileBuilder,
    ) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'recommend_books',
            description: 'Recomenda livros NOVOS, que o usuário não tem, escolhidos pelo app a partir do gosto de leitura do usuário. '.
                'Use quando o usuário pedir uma recomendação, sem precisar citar autor nem assunto. O app escolhe, ordena e explica cada livro.',
            properties: [
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_LIMIT, 'description' => 'Quantidade de livros. Padrão 5, máximo 8.'],
            ],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $profile = $this->profiles->build();

        if ($profile->history->booksRead === 0) {
            return $this->result(books: [], total: 0, unavailable: false, say: self::NO_READINGS_SAY);
        }

        $limit = min(self::MAX_LIMIT, $arguments->integer('limit', 1, PHP_INT_MAX) ?? self::DEFAULT_LIMIT);
        $search = $this->searcher->search($profile);
        $ranked = $this->ranker->rank($search->books, $profile);

        return $this->result(
            books: array_map(self::summaryOf(...), array_slice($ranked, 0, $limit)),
            total: count($ranked),
            unavailable: $search->unavailable,
            say: $this->sayFor($search->unavailable, count($ranked)),
        );
    }

    private function sayFor(bool $unavailable, int $total): ?string
    {
        return match (true) {
            $unavailable => self::UNAVAILABLE_SAY,
            $total === 0 => self::NONE_FOUND_SAY,
            default => null,
        };
    }

    /**
     * @param  list<array<string, mixed>>  $books
     * @return array<string, mixed>
     */
    private function result(array $books, int $total, bool $unavailable, ?string $say): array
    {
        return [
            'books' => $books,
            'total' => $total,
            'unavailable' => $unavailable,
            'note' => self::ORDER_NOTE,
            ...($say === null ? [] : ['say' => $say]),
        ];
    }

    /** @return array<string, mixed> */
    private static function summaryOf(Recommendation $recommendation): array
    {
        $book = $recommendation->book;

        return [
            'title' => $book->title,
            'authors' => $book->authors,
            'year' => $book->publishedYear,
            'pages' => $book->pages,
            'isbn' => $book->isbn13,
            'reason' => $recommendation->reason,
        ];
    }
}

<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Services\Ai\Chat\ToolDefinition;

final class CompareBooksTool implements ChatTool
{
    private const STATUS_OK = 'ok';

    private const STATUS_INVALID = 'invalid';

    private const STATUS_NOT_FOUND = 'not_found';

    private const STATUS_AMBIGUOUS = 'ambiguous';

    private const INVALID_SAY = 'Diga quais são os dois livros.';

    private const SAME_BOOK_SAY = 'Os dois nomes são o mesmo livro.';

    private const READING_DAYS_STATUSES = [ReadingStatus::Read, ReadingStatus::Abandoned];

    /** The winner key in each difference, and whether the smaller value is the better one. */
    private const DIFFERENCE_RULES = [
        'pages' => ['winner' => 'longer', 'lower_wins' => false],
        'rating' => ['winner' => 'higher', 'lower_wins' => false],
        'reading_days' => ['winner' => 'faster', 'lower_wins' => true],
        'year' => ['winner' => 'newer', 'lower_wins' => false],
    ];

    public function __construct(private readonly LibraryBookMatcher $matcher) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'compare_books',
            description: 'Compara dois livros da biblioteca lado a lado.',
            properties: [
                'title_a' => ['type' => 'string', 'description' => 'Título do primeiro livro, como o usuário disse.'],
                'title_b' => ['type' => 'string', 'description' => 'Título do segundo livro, como o usuário disse.'],
                'author_a' => ['type' => 'string', 'description' => 'Parte do nome do autor do primeiro livro, para diferenciar livros com o mesmo título.'],
                'author_b' => ['type' => 'string', 'description' => 'Parte do nome do autor do segundo livro, para diferenciar livros com o mesmo título.'],
            ],
            required: ['title_a', 'title_b'],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $titleA = $arguments->text('title_a');
        $titleB = $arguments->text('title_b');

        if ($titleA === null || $titleB === null) {
            return $this->reply(self::STATUS_INVALID, self::INVALID_SAY);
        }

        $bookA = $this->resolve($titleA, $arguments->text('author_a'));

        if (is_array($bookA)) {
            return $bookA;
        }

        $bookB = $this->resolve($titleB, $arguments->text('author_b'));

        if (is_array($bookB)) {
            return $bookB;
        }

        if ($bookA->is($bookB)) {
            return $this->reply(self::STATUS_INVALID, self::SAME_BOOK_SAY);
        }

        $sideA = $this->sideOf($bookA);
        $sideB = $this->sideOf($bookB);

        return [
            'status' => self::STATUS_OK,
            'books' => [$sideA, $sideB],
            'differences' => $this->differences($sideA, $sideB),
        ];
    }

    /** @return Book|array<string, mixed> */
    private function resolve(string $title, ?string $author): Book|array
    {
        $match = $this->matcher->match($title, $author);

        if ($match->kind === TitleMatchKind::Ambiguous) {
            return $this->ambiguous(array_map(fn (Book $book): string => $book->title, $match->records()));
        }

        return $match->one() ?? $this->reply(self::STATUS_NOT_FOUND, 'Não achei "'.$title.'" na biblioteca.');
    }

    /**
     * @param  list<string>  $titles
     * @return array<string, mixed>
     */
    private function ambiguous(array $titles): array
    {
        return [
            'status' => self::STATUS_AMBIGUOUS,
            'matches' => $titles,
            'say' => 'Há mais de um livro com esse nome: '.implode('; ', $titles).'. Qual deles?',
        ];
    }

    /** @return array<string, mixed> */
    private function sideOf(Book $book): array
    {
        return [
            ...BookSummary::of($book),
            'year' => $book->published_year,
            'publisher' => $book->publisher,
            'reading_days' => $this->readingDays($book),
        ];
    }

    private function readingDays(Book $book): ?int
    {
        $reading = $book->currentReading;

        if ($reading === null || ! in_array($reading->status, self::READING_DAYS_STATUSES, true)) {
            return null;
        }

        if ($reading->started_at === null || $reading->finished_at === null) {
            return null;
        }

        return (int) $reading->started_at->diffInDays($reading->finished_at, true);
    }

    /**
     * @param  array<string, mixed>  $sideA
     * @param  array<string, mixed>  $sideB
     * @return array<string, array<string, int|string|null>|null>
     */
    private function differences(array $sideA, array $sideB): array
    {
        $differences = [];

        foreach (array_keys(self::DIFFERENCE_RULES) as $field) {
            $differences[$field] = $this->difference($sideA, $sideB, $field);
        }

        return $differences;
    }

    /**
     * @param  array<string, mixed>  $sideA
     * @param  array<string, mixed>  $sideB
     * @return array<string, int|string|null>|null
     */
    private function difference(array $sideA, array $sideB, string $field): ?array
    {
        $valueA = $sideA[$field];
        $valueB = $sideB[$field];

        if (! is_int($valueA) || ! is_int($valueB)) {
            return null;
        }

        $rule = self::DIFFERENCE_RULES[$field];

        if ($valueA === $valueB) {
            return [$rule['winner'] => null, 'by' => 0];
        }

        $aIsBigger = $valueA > $valueB;
        $aWins = $rule['lower_wins'] ? ! $aIsBigger : $aIsBigger;

        return [
            $rule['winner'] => $aWins ? $sideA['title'] : $sideB['title'],
            'by' => abs($valueA - $valueB),
        ];
    }

    /** @return array<string, mixed> */
    private function reply(string $status, string $say): array
    {
        return ['status' => $status, 'say' => $say];
    }
}

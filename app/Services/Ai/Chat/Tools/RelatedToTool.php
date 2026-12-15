<?php

namespace App\Services\Ai\Chat\Tools;

use App\Models\Book;
use App\Services\Ai\Chat\ToolDefinition;
use Illuminate\Database\Eloquent\Builder;

final class RelatedToTool implements ChatTool
{
    private const STATUS_OK = 'ok';

    private const STATUS_INVALID = 'invalid';

    private const STATUS_NOT_FOUND = 'not_found';

    private const STATUS_AMBIGUOUS = 'ambiguous';

    private const LIMIT = 8;

    private const REASON_SAME_AUTHOR = 'same_author';

    private const REASON_SAME_GENRE = 'same_genre';

    private const REASON_SAME_PUBLISHER = 'same_publisher';

    private const SCORE_BY_REASON = [
        self::REASON_SAME_AUTHOR => 3,
        self::REASON_SAME_GENRE => 2,
        self::REASON_SAME_PUBLISHER => 1,
    ];

    private const INVALID_SAY = 'Diga qual livro você quer usar como base.';

    private const NONE_SAY = 'Não há outros livros parecidos na biblioteca.';

    private const INCOMPLETE_NOTE = 'A lista está incompleta; mencione que há mais.';

    public function __construct(private readonly LibraryBookMatcher $matcher) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'related_to',
            description: 'Livros da biblioteca parecidos com um livro dado, por autor, gênero e editora.',
            properties: [
                'title' => ['type' => 'string', 'description' => 'Título do livro de referência, como o usuário disse.'],
                'author' => ['type' => 'string', 'description' => 'Parte do nome do autor, para diferenciar livros com o mesmo título.'],
            ],
            required: ['title'],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $title = $arguments->text('title');

        if ($title === null) {
            return $this->reply(self::STATUS_INVALID, self::INVALID_SAY);
        }

        $match = $this->matcher->match($title, $arguments->text('author'));

        if ($match->kind === TitleMatchKind::Ambiguous) {
            return $this->ambiguous(array_map(fn (Book $book): string => $book->title, $match->records()));
        }

        $base = $match->one();

        return $base instanceof Book
            ? $this->relatedTo($base)
            : $this->reply(self::STATUS_NOT_FOUND, 'Não achei "'.$title.'" na biblioteca.');
    }

    /** @return array<string, mixed> */
    private function relatedTo(Book $base): array
    {
        $reasonsByBookId = $this->reasonsByBookId($base);

        if ($reasonsByBookId === []) {
            return [
                'status' => self::STATUS_OK,
                'base' => $this->baseSummary($base),
                'books' => [],
                'total' => 0,
                'say' => self::NONE_SAY,
            ];
        }

        $ranked = $this->ranked($reasonsByBookId);
        $total = count($ranked);

        return [
            'status' => self::STATUS_OK,
            'base' => $this->baseSummary($base),
            'books' => array_slice($ranked, 0, self::LIMIT),
            'total' => $total,
            ...($total > self::LIMIT ? ['note' => self::INCOMPLETE_NOTE] : []),
        ];
    }

    /**
     * @param  array<int, list<string>>  $reasonsByBookId
     * @return list<array<string, mixed>>
     */
    private function ranked(array $reasonsByBookId): array
    {
        $ranked = Book::query()
            ->with(['authors', 'currentReading'])
            ->whereKey(array_keys($reasonsByBookId))
            ->get()
            ->map(fn (Book $book): array => $this->scoredSummary($book, $reasonsByBookId[$book->id]))
            ->all();

        usort($ranked, fn (array $a, array $b): int => ($b['score'] <=> $a['score']) ?: strcmp($a['title'], $b['title']));

        return $ranked;
    }

    /**
     * @param  list<string>  $reasons
     * @return array<string, mixed>
     */
    private function scoredSummary(Book $book, array $reasons): array
    {
        return [
            ...BookSummary::of($book),
            'reasons' => $reasons,
            'score' => array_sum(array_map(fn (string $reason): int => self::SCORE_BY_REASON[$reason], $reasons)),
        ];
    }

    /** @return array<int, list<string>> */
    private function reasonsByBookId(Book $base): array
    {
        $idsByReason = [
            self::REASON_SAME_AUTHOR => $this->bookIdsSharingAuthor($base),
            self::REASON_SAME_GENRE => $this->bookIdsSharingValue($base, 'genre', $base->genre),
            self::REASON_SAME_PUBLISHER => $this->bookIdsSharingValue($base, 'publisher', $base->publisher),
        ];

        $reasonsByBookId = [];

        foreach ($idsByReason as $reason => $bookIds) {
            foreach ($bookIds as $bookId) {
                $reasonsByBookId[$bookId][] = $reason;
            }
        }

        return $reasonsByBookId;
    }

    /** @return list<int> */
    private function bookIdsSharingAuthor(Book $base): array
    {
        $authorIds = $base->authors->pluck('id')->all();

        if ($authorIds === []) {
            return [];
        }

        return $this->bookIds(
            Book::query()
                ->whereKeyNot($base->id)
                ->whereHas('authors', fn (Builder $authors) => $authors->whereIn('authors.id', $authorIds)),
        );
    }

    /**
     * Genre and publisher are compared as the library's search does: accent- and case-insensitive.
     *
     * @return list<int>
     */
    private function bookIdsSharingValue(Book $base, string $column, ?string $value): array
    {
        $normalized = Book::normalizeSearch((string) $value);

        if ($normalized === '') {
            return [];
        }

        $storedValues = Book::query()
            ->whereNotNull($column)
            ->distinct()
            ->pluck($column)
            ->filter(fn (mixed $stored): bool => is_string($stored) && Book::normalizeSearch($stored) === $normalized)
            ->values()
            ->all();

        if ($storedValues === []) {
            return [];
        }

        return $this->bookIds(
            Book::query()
                ->whereKeyNot($base->id)
                ->whereIn($column, $storedValues),
        );
    }

    /**
     * @param  Builder<Book>  $query
     * @return list<int>
     */
    private function bookIds(Builder $query): array
    {
        return array_values($query
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    /** @return array<string, mixed> */
    private function baseSummary(Book $base): array
    {
        return [
            'title' => $base->title,
            'authors' => $base->authors->pluck('name')->values()->all(),
        ];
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
    private function reply(string $status, string $say): array
    {
        return ['status' => $status, 'say' => $say];
    }
}

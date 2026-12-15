<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\ReadingStatus;
use App\Models\Author;
use App\Models\Book;
use App\Services\Ai\Chat\ToolDefinition;
use App\Services\BookLookup\AuthorFacts;
use App\Services\BookLookup\OpenLibraryAvailability;
use App\Services\BookLookup\OpenLibraryProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class LookupAuthorTool implements ChatTool
{
    private const MAX_TEXT_LENGTH = 200;

    private const RATING_PRECISION = 1;

    private const NO_INVENTION_NOTE = 'Não invente dados.';

    private const LOOKUP_HINT_NOTE = 'Se houver nomes em did_you_mean, tente um deles; senão diga que não há esse autor na biblioteca.';

    private const BOOK_TITLE_ERROR = '"%s" é o título de um livro da biblioteca, não um autor. Não responda ainda: chame search_library com title para ver o autor e só então responda.';

    private const RESOLVED_GUIDANCE = ['note' => 'Use só estes dados.'];

    private const UNRESOLVED_GUIDANCE = ['say' => 'Não consegui identificar esse autor com certeza.', 'note' => self::NO_INVENTION_NOTE];

    private const UNAVAILABLE_GUIDANCE = ['say' => 'Não consegui consultar a Open Library agora.', 'note' => self::NO_INVENTION_NOTE];

    public function __construct(
        private readonly OpenLibraryProvider $openLibrary,
        private readonly OpenLibraryAvailability $availability,
    ) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'lookup_author',
            description: 'Fatos sobre um autor (anos de nascimento e morte, obra principal e número de obras no Open Library) '.
                'e o que o usuário tem dele na biblioteca. Use para qualquer fato sobre um autor. '.
                'Para descobrir quem escreveu um livro, use search_library (livros que o usuário tem) ou find_books, não esta ferramenta. '.
                'Use filtros somente quando o usuário pedir.',
            properties: [
                'name' => ['type' => 'string', 'description' => 'Nome de uma pessoa (autor). Nunca um título de livro.'],
            ],
            required: ['name'],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $name = $arguments->text('name', self::MAX_TEXT_LENGTH);

        if ($name === null) {
            return ['error' => 'Informe o nome do autor.'];
        }

        if (TextMatch::authorIdsNamed($name) === [] && TextMatch::namesBookTitle($name)) {
            return ['error' => sprintf(self::BOOK_TITLE_ERROR, $name)];
        }

        $facts = $this->factsFor($name);
        $unavailable = $this->availability->hasJustFailed();
        $libraryStats = $this->libraryStats($name);

        $result = [
            'name' => $name,
            'birth_year' => $facts?->birthYear,
            'death_year' => $facts?->deathYear,
            'top_work' => $facts?->topWork,
            'work_count' => $facts?->workCount,
            'in_library' => $libraryStats,
            'unavailable' => $unavailable,
        ];

        $hint = $libraryStats === null ? AuthorHint::forMissingAuthor($name) : null;

        return [...$result, ...$this->guidanceFor($facts, $unavailable, $hint)];
    }

    /**
     * @param  array{did_you_mean: list<string>, say: string}|null  $hint
     * @return array<string, mixed>
     */
    private function guidanceFor(?AuthorFacts $facts, bool $unavailable, ?array $hint): array
    {
        $outcome = $this->outcomeGuidance($facts, $unavailable);

        if ($hint === null) {
            return $outcome;
        }

        if ($hint['did_you_mean'] === []) {
            return [...$outcome, 'did_you_mean' => []];
        }

        return [
            'say' => $this->joinedSentences([$outcome['say'] ?? null, $hint['say']]),
            'note' => $this->joinedSentences([$outcome['note'] ?? null, self::LOOKUP_HINT_NOTE]),
            'did_you_mean' => $hint['did_you_mean'],
        ];
    }

    /** @return array{say?: string, note?: string} */
    private function outcomeGuidance(?AuthorFacts $facts, bool $unavailable): array
    {
        if ($facts !== null) {
            return self::RESOLVED_GUIDANCE;
        }

        return $unavailable ? self::UNAVAILABLE_GUIDANCE : self::UNRESOLVED_GUIDANCE;
    }

    /** @param list<string|null> $sentences */
    private function joinedSentences(array $sentences): ?string
    {
        $present = array_filter($sentences);

        return $present === [] ? null : implode(' ', $present);
    }

    private function factsFor(string $name): ?AuthorFacts
    {
        return $this->factsFromStoredKeys($name) ?? $this->factsByName($name);
    }

    /** Keys stored by an earlier lookup already identify the author, so the name is not searched again. */
    private function factsFromStoredKeys(string $name): ?AuthorFacts
    {
        $keys = $this->storedKeysNamed($name);

        return $keys === [] ? null : $this->openLibrary->authorFactsByKeys($keys);
    }

    /**
     * Only one library author may match: with several, the name does not say which one is meant.
     *
     * @return list<string>
     */
    private function storedKeysNamed(string $name): array
    {
        $authors = Author::query()
            ->whereIn('id', TextMatch::authorIdsNamed($name))
            ->whereNotNull('open_library_key')
            ->get(['id', 'open_library_key']);

        if ($authors->count() !== 1) {
            return [];
        }

        $keys = $authors->first()?->open_library_key;

        return $keys === null || $keys === '' ? [] : explode(',', $keys);
    }

    /** Open Library may spell an accented name without its accents, so the folded name is tried when the exact one finds nothing sure. */
    private function factsByName(string $name): ?AuthorFacts
    {
        $facts = $this->openLibrary->authorFacts($name);
        $folded = Str::ascii($name);

        if ($facts !== null || $folded === $name) {
            return $facts;
        }

        return $this->openLibrary->authorFacts($folded);
    }

    /**
     * Each book counts once, by its latest reading, so a reread does not inflate the numbers.
     *
     * @return array{books: int, read: int, average_rating: float|null, titles: list<string>}|null
     */
    private function libraryStats(string $name): ?array
    {
        $authorIds = TextMatch::authorIdsNamed($name);

        if ($authorIds === []) {
            return null;
        }

        $books = Book::query()
            ->whereHas('authors', fn (Builder $authors) => $authors->whereIn('authors.id', $authorIds))
            ->with('currentReading')
            ->orderBy('title')
            ->get(['books.id', 'title']);

        return [
            'books' => $books->count(),
            'read' => $books->filter(fn (Book $book): bool => $book->currentReading?->status === ReadingStatus::Read)->count(),
            'average_rating' => $this->averageRating($books),
            'titles' => array_values($books->map(fn (Book $book): string => $book->title)->all()),
        ];
    }

    /** @param Collection<int, Book> $books */
    private function averageRating(Collection $books): ?float
    {
        $ratings = $books->map(fn (Book $book): ?int => $book->currentReading?->rating)->filter(fn (?int $rating): bool => $rating !== null);

        return $ratings->isEmpty() ? null : round((float) $ratings->avg(), self::RATING_PRECISION);
    }
}

<?php

namespace App\Services\Ai\Chat\Tools;

use App\Models\Author;
use App\Models\Book;
use App\Services\Ai\Chat\ToolDefinition;
use App\Services\BookLookup\BookCandidate;
use App\Services\BookLookup\OpenLibraryAvailability;
use App\Services\BookLookup\OpenLibraryProvider;
use App\Services\Recommendation\AuthorNameMatch;
use App\Support\BookIdentity;

final class FindBooksTool implements ChatTool
{
    private const DEFAULT_LIMIT = 8;

    private const MAX_LIMIT = 15;

    private const MAX_TEXT_LENGTH = 200;

    private const NOT_TEXT_ERROR = 'A editora precisa ser um texto, por exemplo "Editora 34".';

    private const MISSING_SEARCH_ERROR = 'Informe um autor, um assunto ou uma editora.';

    private const PUBLISHER_SAY = 'Encontrei %d livro(s) da editora %s no Open Library. Só listo edições em português do Brasil, e a lista pode estar incompleta.';

    private const SHOWN_SAY = 'Mostro os primeiros %d.';

    private const NO_PUBLISHER_SAY = 'Não encontrei livros da editora %s em edições em português do Brasil.';

    private const PUBLISHER_UNAVAILABLE_SAY = 'Não consegui consultar a Open Library agora, então não sei se a editora %s tem esses livros.';

    private const TRUNCATED_SAY = 'Encontrei %d livro(s) e mostro os primeiros %d; a lista pode estar incompleta.';

    public function __construct(
        private readonly OpenLibraryProvider $openLibrary,
        private readonly OpenLibraryAvailability $availability,
    ) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'find_books',
            description: 'Pesquisa livros NOVOS, que o usuário não tem, no Open Library, por autor, texto livre (título, assunto, série ou palavra-chave) e/ou editora. '.
                'Use só quando o usuário pedir livros de fora da biblioteca ou sugestões. Os resultados nunca incluem livros que já estão na biblioteca. '.
                'Não diz se o usuário tem um livro nem quantas páginas tem um livro da biblioteca: para um título que o usuário citou, use search_library antes. '.
                'Use filtros somente quando o usuário pedir.',
            properties: [
                'author' => ['type' => 'string', 'description' => 'Nome do autor.'],
                'publisher' => ['type' => 'string', 'description' => 'Nome da editora que o usuário citou, por exemplo "Editora 34", "Penguin" ou "Companhia das Letras". Use quando o usuário pedir livros de uma editora. Nunca para autor ou assunto.'],
                'query' => ['type' => 'string', 'description' => 'Só assunto, título, série ou palavra-chave. Nunca adjetivos como curto, longo, bom ou novo: para livros curtos use max_pages.'],
                'max_pages' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Número máximo de páginas. Só para pedidos de livros curtos.'],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_LIMIT, 'description' => 'Quantidade de livros. Padrão 8, máximo 15.'],
            ],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        if ($arguments->isNotText('publisher')) {
            return ['error' => self::NOT_TEXT_ERROR];
        }

        $author = $arguments->text('author', self::MAX_TEXT_LENGTH);
        $query = $arguments->text('query', self::MAX_TEXT_LENGTH);
        $publisher = $arguments->text('publisher', self::MAX_TEXT_LENGTH);

        if ($author === null && $query === null && $publisher === null) {
            return ['error' => self::MISSING_SEARCH_ERROR];
        }

        $works = $this->openLibrary->searchWorks($author, $query, $publisher);
        $unavailable = $this->availability->hasJustFailed();
        $owned = $this->ownedKeys();
        $maxPages = $arguments->integer('max_pages', 1, PHP_INT_MAX);
        $limit = min(self::MAX_LIMIT, $arguments->integer('limit', 1, PHP_INT_MAX) ?? self::DEFAULT_LIMIT);

        $books = array_values(array_filter(
            $works,
            fn (BookCandidate $work): bool => $work->isUsable()
                && $this->isBy($work, $author)
                && $this->isFromPublisher($work, $publisher)
                && $this->isShortEnough($work, $maxPages)
                && ! $this->isOwned($work, $owned),
        ));
        $shown = array_slice($books, 0, $limit);

        return [
            'total' => count($books),
            'books' => array_map(self::summaryOf(...), $shown),
            'unavailable' => $unavailable,
            ...$this->sayFor($publisher, count($books), count($shown), $unavailable),
        ];
    }

    private function isBy(BookCandidate $work, ?string $author): bool
    {
        return $author === null || AuthorNameMatch::matchesAny($author, $work->authors);
    }

    /** The provider names the publisher only for editions that match the requested one. */
    private function isFromPublisher(BookCandidate $work, ?string $publisher): bool
    {
        return $publisher === null || $work->publisher !== null;
    }

    /** Books with an unknown page count are left out when the user asked for short ones. */
    private function isShortEnough(BookCandidate $work, ?int $maxPages): bool
    {
        return $maxPages === null || ($work->pages !== null && $work->pages <= $maxPages);
    }

    /**
     * Every edition of a work counts, since a library book may match a different ISBN of the same work.
     *
     * @param  array<string, true>  $owned
     */
    private function isOwned(BookCandidate $work, array $owned): bool
    {
        $keys = [];

        foreach ([$work->isbn13, ...$work->brazilianIsbns] as $isbn) {
            $keys = [...$keys, ...BookIdentity::keys($work->title, $work->authors, $isbn)];
        }

        return array_intersect_key(array_flip($keys), $owned) !== [];
    }

    /** @return array{say?: string} */
    private function sayFor(?string $publisher, int $total, int $shown, bool $unavailable): array
    {
        $isTruncated = $total > $shown;

        if ($publisher === null) {
            return $isTruncated ? ['say' => sprintf(self::TRUNCATED_SAY, $total, $shown)] : [];
        }

        return ['say' => match (true) {
            $total === 0 && $unavailable => sprintf(self::PUBLISHER_UNAVAILABLE_SAY, $publisher),
            $total === 0 => sprintf(self::NO_PUBLISHER_SAY, $publisher),
            $isTruncated => sprintf(self::PUBLISHER_SAY, $total, $publisher).' '.sprintf(self::SHOWN_SAY, $shown),
            default => sprintf(self::PUBLISHER_SAY, $total, $publisher),
        }];
    }

    /** @return array<string, true> */
    private function ownedKeys(): array
    {
        $owned = [];

        foreach (Book::query()->with('authors:id,name')->get(['books.id', 'title', 'isbn_13', 'isbn_10']) as $book) {
            foreach (BookIdentity::keys($book->title, $this->authorNames($book), $book->isbn_13, $book->isbn_10) as $key) {
                $owned[$key] = true;
            }
        }

        return $owned;
    }

    /** @return list<string> */
    private function authorNames(Book $book): array
    {
        return array_values($book->authors->map(fn (Author $author): string => $author->name)->all());
    }

    /** @return array<string, mixed> */
    private static function summaryOf(BookCandidate $work): array
    {
        return [
            'title' => $work->title,
            'authors' => $work->authors,
            'year' => $work->publishedYear,
            'pages' => $work->pages,
            'isbn' => $work->isbn13,
            ...($work->publisher === null ? [] : ['publisher' => $work->publisher]),
        ];
    }
}

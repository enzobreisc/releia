<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\Reading;
use App\Services\Ai\Chat\ToolDefinition;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class SearchLibraryTool implements ChatTool
{
    private const DEFAULT_LIMIT = 30;

    private const MAX_LIMIT = 50;

    private const MIN_RATING = 1;

    private const MAX_RATING = 5;

    private const MONTHS_IN_YEAR = 12;

    private const MIN_YEAR = 1900;

    private const MAX_YEAR = 2100;

    private const SORT_PAGES = 'pages';

    private const SORT_PAGES_ASCENDING = 'pages_asc';

    private const SORT_RATING = 'rating';

    private const SORT_TITLE = 'title';

    private const SORT_FINISHED_AT = 'finished_at';

    private const SORTS = [self::SORT_PAGES, self::SORT_PAGES_ASCENDING, self::SORT_RATING, self::SORT_TITLE, self::SORT_FINISHED_AT];

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'search_library',
            description: 'Pesquisa os livros que o usuário TEM na biblioteca, com status de leitura, nota, páginas e data de término. '.
                'Todos os filtros são opcionais. Para checar se o usuário tem um livro específico, use title: resultado vazio '.
                'significa que ele não o tem (o livro pode nem existir). Para livros que o usuário não tem, use outra ferramenta. '.
                'Use também para listar ou contar livros terminados em um mês ou ano (finished_month/finished_year). '.
                'Use filtros somente quando o usuário pedir.',
            properties: [
                'author' => ['type' => 'string', 'description' => 'Só use se o usuário pediu um autor, citando o nome de uma pessoa; um tema como filosofia nunca é autor. Parte do nome; acentos e maiúsculas não importam.'],
                'title' => ['type' => 'string', 'description' => 'Só use se o usuário pediu um título ou quer checar um livro específico. Parte do título; acentos e maiúsculas não importam.'],
                'status' => ['type' => 'string', 'enum' => self::statuses(), 'description' => 'Só use se o usuário falou do estado de leitura (lido, lendo, abandonado, na fila). Status de leitura atual do livro.'],
                'genre' => ['type' => 'string', 'description' => 'Só use se o usuário citou um gênero ou tema. Gênero do livro; acentos e maiúsculas não importam.'],
                'min_rating' => ['type' => 'integer', 'minimum' => self::MIN_RATING, 'maximum' => self::MAX_RATING, 'description' => 'Só use se o usuário pediu uma nota mínima. Nota mínima, de 1 a 5.'],
                'max_rating' => ['type' => 'integer', 'minimum' => self::MIN_RATING, 'maximum' => self::MAX_RATING, 'description' => 'Só use se o usuário pediu uma nota máxima. Nota máxima, de 1 a 5.'],
                'max_pages' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Só use se o usuário pediu livros de até certo número de páginas. Número máximo de páginas.'],
                'finished_month' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MONTHS_IN_YEAR, 'description' => 'Só use se o usuário pediu um mês de término. Mês de 1 a 12; sem finished_year vale o ano atual.'],
                'finished_year' => ['type' => 'integer', 'minimum' => self::MIN_YEAR, 'maximum' => self::MAX_YEAR, 'description' => 'Só use se o usuário pediu um ano de término. Sozinho, filtra o ano inteiro.'],
                'sort' => [
                    'type' => 'string',
                    'enum' => self::SORTS,
                    'description' => 'Só use se o usuário pediu uma ordenação. pages, rating e finished_at do maior para o menor; pages_asc do menor para o maior (o livro mais curto); title em ordem alfabética.',
                ],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_LIMIT, 'description' => 'Só use se o usuário pediu uma quantidade de livros. Padrão 30, máximo 50.'],
            ],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $books = $this->matchingBooks($arguments);
        $total = $books->count();
        $limit = min(self::MAX_LIMIT, $arguments->integer('limit', 1, PHP_INT_MAX) ?? self::DEFAULT_LIMIT);

        $summaries = $this->sorted($books, $arguments->oneOf('sort', self::SORTS))
            ->limit($limit)
            ->get()
            ->map(fn (Book $book): array => BookSummary::of($book))
            ->values()
            ->all();

        $result = ['total' => $total, 'books' => $summaries];

        return $total === 0 ? $result + $this->missingAuthorHint($arguments->text('author')) : $result;
    }

    /** @return array<string, mixed> */
    private function missingAuthorHint(?string $author): array
    {
        if ($author === null || TextMatch::authorIdsNamed($author) !== []) {
            return [];
        }

        return AuthorHint::forMissingAuthor($author);
    }

    /** @return Builder<Book> */
    private function matchingBooks(ToolArguments $arguments): Builder
    {
        $books = Book::query()->select('books.*')->with(['authors', 'currentReading']);

        $books = $this->filterByTitle($books, $arguments->text('title'));
        $books = $this->filterByAuthor($books, $arguments->text('author'));
        $books = $this->filterByGenre($books, $arguments->text('genre'));
        $books = $this->filterByMaxPages($books, $arguments->integer('max_pages', 1, PHP_INT_MAX));

        return $this->filterByCurrentReading($books, $arguments);
    }

    /**
     * @param  Builder<Book>  $books
     * @return Builder<Book>
     */
    private function filterByTitle(Builder $books, ?string $title): Builder
    {
        return $title === null ? $books : $books->whereIn('books.id', TextMatch::bookIdsWithTitle($title));
    }

    /**
     * @param  Builder<Book>  $books
     * @return Builder<Book>
     */
    private function filterByAuthor(Builder $books, ?string $author): Builder
    {
        if ($author === null) {
            return $books;
        }

        return $books->whereHas('authors', fn (Builder $authors) => $authors->whereIn('authors.id', TextMatch::authorIdsNamed($author)));
    }

    /**
     * @param  Builder<Book>  $books
     * @return Builder<Book>
     */
    private function filterByGenre(Builder $books, ?string $genre): Builder
    {
        return $genre === null ? $books : $books->whereIn('books.genre', TextMatch::genresNamed($genre));
    }

    /**
     * @param  Builder<Book>  $books
     * @return Builder<Book>
     */
    private function filterByMaxPages(Builder $books, ?int $maxPages): Builder
    {
        return $maxPages === null ? $books : $books->where('books.pages', '<=', $maxPages);
    }

    /**
     * Status, rating and finish date belong to the current reading, so a reread is judged by its latest pass.
     *
     * @param  Builder<Book>  $books
     * @return Builder<Book>
     */
    private function filterByCurrentReading(Builder $books, ToolArguments $arguments): Builder
    {
        $status = $arguments->oneOf('status', self::statuses());
        $minRating = $arguments->integer('min_rating', self::MIN_RATING, self::MAX_RATING);
        $maxRating = $arguments->integer('max_rating', self::MIN_RATING, self::MAX_RATING);
        $window = $this->finishedWindow($arguments);

        if ($status === null && $minRating === null && $maxRating === null && $window === null) {
            return $books;
        }

        $readings = Reading::query()->current();

        if ($status !== null) {
            $readings->where('status', $status);
        }

        if ($minRating !== null) {
            $readings->where('rating', '>=', $minRating);
        }

        if ($maxRating !== null) {
            $readings->where('rating', '<=', $maxRating);
        }

        if ($window !== null) {
            $window->apply($readings, 'finished_at');
        }

        return $books->whereIn('books.id', $readings->select('book_id'));
    }

    private function finishedWindow(ToolArguments $arguments): ?ReadingWindow
    {
        $month = $arguments->integer('finished_month', 1, self::MONTHS_IN_YEAR);
        $year = $arguments->integer('finished_year', self::MIN_YEAR, self::MAX_YEAR);

        if ($month !== null) {
            return ReadingWindow::month($year ?? CarbonImmutable::today()->year, $month);
        }

        return $year === null ? null : ReadingWindow::year($year);
    }

    /** @return list<string> */
    private static function statuses(): array
    {
        return array_column(ReadingStatus::options(), 'value');
    }

    /**
     * @param  Builder<Book>  $books
     * @return Builder<Book>
     */
    private function sorted(Builder $books, ?string $sort): Builder
    {
        $sorted = match ($sort) {
            self::SORT_PAGES => $books->orderByDesc('books.pages'),
            self::SORT_PAGES_ASCENDING => $books->orderBy('books.pages'),
            self::SORT_RATING => $books->addSelect(['current_rating' => Reading::currentRatingOfBook()])->orderByDesc('current_rating'),
            self::SORT_FINISHED_AT => $books->addSelect(['current_finished_at' => Reading::currentFinishedAtOfBook()])->orderByDesc('current_finished_at'),
            default => $books->orderBy('books.title'),
        };

        return $sorted->orderBy('books.id');
    }
}

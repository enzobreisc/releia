<?php

namespace App\Services\Ai\Chat\Tools;

use App\Models\Book;
use App\Models\ShoppingItem;
use App\Services\Ai\Chat\ToolDefinition;
use App\Services\BookLookup\BookCandidate;
use App\Services\BookLookup\OpenLibraryAvailability;
use App\Services\BookLookup\OpenLibraryProvider;
use App\Services\PriceLookup\EstanteVirtualProvider;
use App\Services\PriceLookup\PriceLookupResult;
use App\Services\PriceLookup\PriceStatus;
use App\Services\Recommendation\AuthorNameMatch;
use App\Support\BookIdentity;
use App\Support\Isbn;
use App\Support\Money;

final class LookupPriceTool implements ChatTool
{
    private const STORE = 'Estante Virtual';

    private const MAX_TEXT_LENGTH = 200;

    private const MAX_ISBN_LENGTH = 20;

    private const FOUND_SAY = 'O menor preço na Estante Virtual agora é %s.';

    private const AMBIGUOUS_SAY = 'Há mais de um livro com esse nome: %s. Qual deles?';

    private const MATCHED_SAY = 'O preço é de "%s".';

    private const NO_LISTING_SAY = 'Não há oferta desse livro na Estante Virtual agora.';

    private const UNAVAILABLE_SAY = 'Não consegui consultar o preço agora: a loja bloqueou ou está fora do ar.';

    private const NO_ISBN_SAY = 'Não consegui identificar a edição para consultar o preço.';

    private const NOT_FOR_SALE_NOTE = 'Não diga que o livro não está à venda.';

    private const NO_LISTING_GUIDANCE = ['say' => self::NO_LISTING_SAY];

    private const UNAVAILABLE_GUIDANCE = ['say' => self::UNAVAILABLE_SAY, 'note' => self::NOT_FOR_SALE_NOTE];

    private const NO_ISBN_GUIDANCE = ['say' => self::NO_ISBN_SAY, 'note' => self::NOT_FOR_SALE_NOTE];

    public function __construct(
        private readonly OpenLibraryProvider $openLibrary,
        private readonly OpenLibraryAvailability $availability,
        private readonly EstanteVirtualProvider $prices,
    ) {}

    public function definition(): ToolDefinition
    {
        return new ToolDefinition(
            name: 'lookup_price',
            description: 'Consulta o menor preço atual de um livro no Brasil (Estante Virtual). O livro pode estar ou não na biblioteca. '.
                'Se estiver na lista de compras, o resultado traz o preço estimado anotado para comparação. Não altera nada. '.
                'Use filtros somente quando o usuário pedir.',
            properties: [
                'title' => ['type' => 'string', 'description' => 'Título do livro.'],
                'author' => ['type' => 'string', 'description' => 'Nome do autor, para diferenciar livros com o mesmo título.'],
                'isbn' => ['type' => 'string', 'description' => 'ISBN, se o usuário informar.'],
            ],
            required: ['title'],
        );
    }

    public function run(ToolArguments $arguments): array
    {
        $title = $arguments->text('title', self::MAX_TEXT_LENGTH);

        if ($title === null) {
            return ['error' => 'Informe o título do livro.'];
        }

        $givenIsbn = $this->validIsbn($arguments->text('isbn', self::MAX_ISBN_LENGTH));
        $library = $this->libraryMatch($title);
        $shopping = $this->shoppingMatch($title);
        $ambiguousTitles = $givenIsbn === null ? $this->ambiguousTitles($library, $shopping) : null;

        if ($ambiguousTitles !== null) {
            return $this->ambiguousReply($title, $ambiguousTitles);
        }

        $edition = $givenIsbn !== null
            ? $this->givenEdition($givenIsbn, $title)
            : $this->resolveEdition($title, $arguments->text('author', self::MAX_TEXT_LENGTH), $library, $shopping);

        $reply = [
            'title' => $edition['title'],
            'isbn' => $edition['isbn'],
            'store' => self::STORE,
            ...$this->priceFields($edition['isbn']),
            ...$this->shoppingListFields($shopping),
        ];

        return $this->mentionMatchedTitle($reply, $title, $edition['title']);
    }

    /**
     * @return array{isbn: string, title: string}
     */
    private function givenEdition(string $isbn, string $title): array
    {
        return ['isbn' => $isbn, 'title' => $this->knownEditionTitle($isbn) ?? $title];
    }

    private function knownEditionTitle(string $isbn): ?string
    {
        return Book::query()->where('isbn_13', $isbn)->value('title')
            ?? ShoppingItem::query()->where('isbn', $isbn)->value('title');
    }

    /**
     * The edition and its title come from the same record: the library book, then the shopping item, then
     * the Open Library work.
     *
     * @param  TitleMatch<Book>  $library
     * @param  TitleMatch<ShoppingItem>  $shopping
     * @return array{isbn: ?string, title: string}
     */
    private function resolveEdition(string $title, ?string $author, TitleMatch $library, TitleMatch $shopping): array
    {
        if ($book = $library->one()) {
            return ['isbn' => $book->isbn_13, 'title' => $book->title];
        }

        $item = $shopping->one();
        $shoppingIsbn = $this->validIsbn($item?->isbn);

        if ($item !== null && $shoppingIsbn !== null) {
            return ['isbn' => $shoppingIsbn, 'title' => $item->title];
        }

        $work = $this->openLibraryWork($title, $author);

        if ($work !== null) {
            return ['isbn' => $work->isbn13, 'title' => $work->title];
        }

        return ['isbn' => null, 'title' => $item === null ? $title : $item->title];
    }

    /**
     * @param  array<string, mixed>  $reply
     * @return array<string, mixed>
     */
    private function mentionMatchedTitle(array $reply, string $typedTitle, string $matchedTitle): array
    {
        if (Book::normalizeSearch($typedTitle) === Book::normalizeSearch($matchedTitle)) {
            return $reply;
        }

        return [
            'title' => $matchedTitle,
            'matched_from' => $typedTitle,
            ...array_diff_key($reply, ['title' => true]),
            'say' => sprintf(self::MATCHED_SAY, $matchedTitle).' '.$reply['say'],
        ];
    }

    /** @return TitleMatch<Book> */
    private function libraryMatch(string $title): TitleMatch
    {
        $books = Book::query()->whereNotNull('isbn_13')->get(['title', 'isbn_13']);

        return TitleMatcher::match($title, $books, fn (Book $book): string => $book->title);
    }

    /** @return TitleMatch<ShoppingItem> */
    private function shoppingMatch(string $title): TitleMatch
    {
        $items = ShoppingItem::query()->whereNull('bought_at')->get();

        return TitleMatcher::match($title, $items, fn (ShoppingItem $item): string => $item->title);
    }

    /**
     * Only the library and the shopping list can name an edition the user means; without a given ISBN, a
     * title they hold twice cannot be priced until the user says which one.
     *
     * @param  TitleMatch<Book>  $library
     * @param  TitleMatch<ShoppingItem>  $shopping
     * @return list<string>|null
     */
    private function ambiguousTitles(TitleMatch $library, TitleMatch $shopping): ?array
    {
        if ($library->kind === TitleMatchKind::Ambiguous) {
            return array_map(fn (Book $book): string => $book->title, $library->records());
        }

        if ($library->kind === TitleMatchKind::None && $shopping->kind === TitleMatchKind::Ambiguous) {
            return array_map(fn (ShoppingItem $item): string => $item->title, $shopping->records());
        }

        return null;
    }

    /**
     * @param  list<string>  $titles
     * @return array<string, mixed>
     */
    private function ambiguousReply(string $title, array $titles): array
    {
        return [
            'title' => $title,
            'found' => false,
            'ambiguous' => $titles,
            'say' => sprintf(self::AMBIGUOUS_SAY, implode('; ', $titles)),
        ];
    }

    /** @return array<string, mixed> */
    private function priceFields(?string $isbn): array
    {
        if ($isbn === null) {
            // Without an ISBN the store is not asked; Open Library is the only source of one that can fail.
            return $this->availability->hasJustFailed()
                ? $this->priceFieldsFor(null, true, self::UNAVAILABLE_GUIDANCE)
                : $this->priceFieldsFor(null, false, self::NO_ISBN_GUIDANCE);
        }

        $quote = $this->prices->lookupPrice($isbn);

        return match ($quote->status) {
            PriceStatus::Found => $this->foundPriceFields($quote),
            PriceStatus::NoListing => $this->priceFieldsFor(null, false, self::NO_LISTING_GUIDANCE),
            PriceStatus::Unavailable => $this->priceFieldsFor(null, true, self::UNAVAILABLE_GUIDANCE),
        };
    }

    /** @return array<string, mixed> */
    private function foundPriceFields(PriceLookupResult $quote): array
    {
        $cents = $quote->cents ?? 0;

        return $this->priceFieldsFor($cents, false, ['say' => sprintf(self::FOUND_SAY, Money::format($cents))]);
    }

    /**
     * @param  array{say: string, note?: string}  $guidance
     * @return array<string, mixed>
     */
    private function priceFieldsFor(?int $cents, bool $unavailable, array $guidance): array
    {
        return [
            'price' => $cents === null ? null : Money::format($cents),
            'price_cents' => $cents,
            'found' => $cents !== null,
            'unavailable' => $unavailable,
            ...$guidance,
        ];
    }

    private function validIsbn(?string $value): ?string
    {
        return $value === null ? null : Isbn::toIsbn13($value);
    }

    private function openLibraryWork(string $title, ?string $author): ?BookCandidate
    {
        $wantedTitle = BookIdentity::normalizeTitle($title);

        foreach ($this->openLibrary->search(trim($title.' '.$author)) as $work) {
            if ($this->isSameWork($work, $wantedTitle, $author) && $work->isbn13 !== null) {
                return $work;
            }
        }

        return null;
    }

    private function isSameWork(BookCandidate $work, string $wantedTitle, ?string $author): bool
    {
        return BookIdentity::normalizeTitle($work->title) === $wantedTitle
            && ($author === null || AuthorNameMatch::matchesAny($author, $work->authors));
    }

    /**
     * @param  TitleMatch<ShoppingItem>  $shopping
     * @return array<string, mixed>
     */
    private function shoppingListFields(TitleMatch $shopping): array
    {
        $item = $shopping->one();

        if ($item === null) {
            return [];
        }

        return [
            'on_shopping_list' => true,
            'estimated_price' => $item->estimated_price_cents === null ? null : Money::format($item->estimated_price_cents),
        ];
    }
}

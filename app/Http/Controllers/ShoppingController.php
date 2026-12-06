<?php

namespace App\Http\Controllers;

use App\Enums\ShoppingSort;
use App\Enums\StoreType;
use App\Http\Presenters\BookPresenter;
use App\Http\Presenters\QueuePresenter;
use App\Http\Requests\ShoppingItemRequest;
use App\Http\Requests\ShoppingPriceRequest;
use App\Http\Requests\ShoppingSelectionRequest;
use App\Models\Book;
use App\Models\QueueItem;
use App\Models\ShoppingItem;
use App\Services\BookLookupService;
use App\Services\ShoppingService;
use App\Services\UndoService;
use App\Support\AmazonLink;
use App\Support\Money;
use App\Support\Number;
use App\Support\Ordinal;
use App\Support\StoreLinks;
use App\Support\Toast;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Native\Desktop\Facades\Shell;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ShoppingController extends Controller
{
    private const MATCH_LIMIT = 5;

    public function __construct(private readonly ShoppingService $shopping) {}

    public function fromBook(Book $book): RedirectResponse
    {
        $title = $book->title;

        if ($this->shopping->fromWishlist($book) === null) {
            Toast::error(__(':title não pode ir para as compras', ['title' => $title]), __('só livros em "quero ler", sem leitura iniciada'));

            return back();
        }

        Toast::success(__(':title foi para as compras', ['title' => $title]), __('saiu de "quero ler"'));

        return to_route('shopping.index');
    }

    public function index(Request $request, BookLookupService $lookup): Response
    {
        $store = StoreType::tryFrom($request->string('store')->toString());
        $search = $request->string('q')->trim()->toString();
        $sort = ShoppingSort::tryFrom($request->string('sort')->toString());

        $shopping = $this->shopping->list($store, $search, $sort);
        $pending = $shopping->whereNull('bought_at');
        $queuedBookIds = QueueItem::query()->pluck('book_id');
        $storeCounts = $this->shopping->pendingCountsByStore();

        return Inertia::render('shopping', [
            'shopping' => $shopping->map(fn (ShoppingItem $item) => QueuePresenter::shoppingItem($item, $queuedBookIds))->values(),
            'stores' => array_map(fn (array $option) => [
                ...$option,
                'count' => (int) ($storeCounts[$option['value']] ?? 0),
            ], StoreType::options()),
            'filters' => [
                'store' => $store?->value,
                'q' => $search !== '' ? $search : null,
                'sort' => $sort?->value,
            ],
            'queue_on_buy' => ShoppingService::queueOnBuy(),
            'matches' => Inertia::optional(fn () => $this->matches($request->string('match')->trim()->toString(), $lookup)),
            'totals' => [
                'pending_count' => $pending->count(),
                'pending_cents' => (int) $pending->sum('estimated_price_cents'),
            ],
        ]);
    }

    /**
     * @return array{query: string, isbn_from_url: string|null, items: list<array<string, mixed>>}
     */
    private function matches(string $query, BookLookupService $lookup): array
    {
        $isbn = AmazonLink::isbnFromUrl($query);
        // A link without an ISBN (another store, product without a book ASIN) does not become a title search.
        $search = $isbn ?? (preg_match('~^https?://~i', $query) === 1 ? '' : $query);

        return [
            'query' => $query,
            'isbn_from_url' => $isbn,
            'items' => BookPresenter::candidates(array_slice($lookup->search($search), 0, self::MATCH_LIMIT)),
        ];
    }

    public function store(ShoppingItemRequest $request): RedirectResponse
    {
        $item = $this->shopping->add($request->payload());

        Toast::success(__('Adicionado à lista de compras'), $item->title);

        return back();
    }

    public function update(ShoppingPriceRequest $request, ShoppingItem $shoppingItem): RedirectResponse
    {
        $this->shopping->updatePrice($shoppingItem, $request->cents());

        Toast::success(__('Preço atualizado'), $shoppingItem->title);

        return back();
    }

    public function lookupPrice(ShoppingItem $shoppingItem, UndoService $undo): RedirectResponse
    {
        if ($shoppingItem->isbn === null) {
            Toast::error(__('Sem ISBN não dá para buscar o preço'), __('Anote o preço à mão.'));

            return back();
        }

        $snapshot = $undo->capture([UndoService::scope('shopping_items', ['id' => $shoppingItem->id])]);
        $cents = $this->shopping->lookupPrice($shoppingItem);

        if ($cents === null) {
            Toast::error(__('Não achei o preço dessa edição'), __('Não está à venda na Estante Virtual, ou o site não respondeu. Anote à mão.'));

            return back();
        }

        Toast::success(
            __('A partir de :price', ['price' => Money::format($cents)]),
            $shoppingItem->title.' · '.__('menor preço na Estante Virtual (inclui usados)'),
            null,
            $undo->remember($snapshot),
        );

        return back();
    }

    /** The native window cannot open new tabs, so the link goes through NativePHP's Shell. */
    public function open(Request $request, ShoppingItem $shoppingItem): RedirectResponse|SymfonyResponse
    {
        $data = $request->validate(['store' => ['nullable', Rule::in(StoreLinks::keys())]]);
        $url = $shoppingItem->shopUrl($data['store'] ?? null);

        if (! config('nativephp-internal.running')) {
            return Inertia::location($url);
        }

        Shell::openExternal($url);

        return back();
    }

    public function destroy(ShoppingItem $shoppingItem, UndoService $undo): RedirectResponse
    {
        $snapshot = $undo->capture([UndoService::scope('shopping_items', ['id' => $shoppingItem->id])]);
        $shoppingItem->delete();

        Toast::success(__('Item removido'), $shoppingItem->title.$this->priceSuffix($shoppingItem), null, $undo->remember($snapshot));

        return back();
    }

    public function buy(Request $request, ShoppingItem $shoppingItem, UndoService $undo): RedirectResponse
    {
        $queue = $request->has('queue') ? $request->boolean('queue') : ShoppingService::queueOnBuy();
        $snapshot = $undo->capture([
            UndoService::scope('shopping_items', ['id' => $shoppingItem->id]),
            UndoService::scope('queue_items'),
        ]);

        $this->shopping->buy($shoppingItem, $queue);
        $shoppingItem->refresh();

        // Undo restores the item as not bought, but keeps the link to the book already created.
        $snapshot = $undo->override($snapshot, 'shopping_items', ['book_id' => $shoppingItem->book_id]);
        $position = $shoppingItem->book_id === null ? null : QueueItem::query()->where('book_id', $shoppingItem->book_id)->value('position');

        Toast::success(
            __('Comprado'),
            $shoppingItem->title.' · '.($queue && $position !== null
                ? __('foi para quero ler e entrou em :position na fila', ['position' => Ordinal::masculine((int) $position)])
                : __('foi para quero ler')),
            null,
            $undo->remember($snapshot),
        );

        return back();
    }

    public function buyMany(ShoppingSelectionRequest $request, UndoService $undo): RedirectResponse
    {
        $items = $request->shoppingItems()->whereNull('bought_at')->values();

        if ($items->isEmpty()) {
            return back();
        }

        $queue = ShoppingService::queueOnBuy();
        $snapshot = $undo->capture([...$this->itemScopes($items), UndoService::scope('queue_items')]);

        $this->shopping->buyMany($items, $queue);

        // Undo restores the items as not bought, but keeps the links to the books already created.
        foreach ($items as $item) {
            $snapshot = $undo->override($snapshot, 'shopping_items', ['book_id' => $item->book_id], ['id' => $item->id]);
        }

        Toast::success(
            $items->count() === 1 ? __('Comprado') : __(':count livros comprados', ['count' => Number::format($items->count())]),
            $items->pluck('title')->implode(', ').' · '.($queue ? __('em quero ler e na fila') : __('em quero ler')),
            null,
            $undo->remember($snapshot),
        );

        return back();
    }

    public function destroyMany(ShoppingSelectionRequest $request, UndoService $undo): RedirectResponse
    {
        $items = $request->shoppingItems();
        $snapshot = $undo->capture($this->itemScopes($items));

        $items->each->delete();

        Toast::success(
            $items->count() === 1 ? __('Item removido') : __(':count itens removidos', ['count' => Number::format($items->count())]),
            $items->pluck('title')->implode(', '),
            null,
            $undo->remember($snapshot),
        );

        return back();
    }

    public function priority(Request $request, ShoppingItem $shoppingItem, UndoService $undo): RedirectResponse
    {
        $data = $request->validate(['is_priority' => ['required', 'boolean']]);

        $shoppingItem->update(['is_priority' => (bool) $data['is_priority']]);
        // No notice here, so the previous undo must end: its snapshot could revert the star.
        $undo->forget();

        return back();
    }

    public function unbuy(ShoppingItem $shoppingItem, UndoService $undo): RedirectResponse
    {
        $snapshot = $undo->capture([
            UndoService::scope('shopping_items', ['id' => $shoppingItem->id]),
            UndoService::scope('queue_items'),
        ]);

        $wasQueued = $shoppingItem->book_id !== null && QueueItem::query()->where('book_id', $shoppingItem->book_id)->exists();
        $this->shopping->unbuy($shoppingItem);
        $stillQueued = $shoppingItem->book_id !== null && QueueItem::query()->where('book_id', $shoppingItem->book_id)->exists();

        Toast::success(
            __('Desmarcado como comprado'),
            $shoppingItem->title.($wasQueued && ! $stillQueued ? ' · '.__('saiu da fila') : ''),
            null,
            $undo->remember($snapshot),
        );

        return back();
    }

    public function preference(Request $request): RedirectResponse
    {
        $data = $request->validate(['queue_on_buy' => ['required', 'boolean']]);

        ShoppingService::setQueueOnBuy((bool) $data['queue_on_buy']);

        return back();
    }

    /**
     * @param  Collection<int, ShoppingItem>  $items
     * @return list<array{table: string, where: array<string, mixed>, key: string|null}>
     */
    private function itemScopes(Collection $items): array
    {
        return array_values($items->map(fn (ShoppingItem $item) => UndoService::scope('shopping_items', ['id' => $item->id]))->all());
    }

    private function priceSuffix(ShoppingItem $item): string
    {
        return $item->estimated_price_cents === null ? '' : ' · '.Money::format($item->estimated_price_cents);
    }
}

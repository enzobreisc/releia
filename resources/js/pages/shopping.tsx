import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { AddItemDialog } from '@/components/shopping/add-item-dialog';
import { BoughtSection } from '@/components/shopping/bought-section';
import { SelectionBar } from '@/components/shopping/selection-bar';
import { ShoppingGroup } from '@/components/shopping/shopping-group';
import { ShoppingHeader } from '@/components/shopping/shopping-header';
import { ShoppingToolbar } from '@/components/shopping/shopping-toolbar';
import type { ShoppingFilters } from '@/components/shopping/shopping-toolbar';
import { useSelection } from '@/hooks/use-selection';
import { useTranslation } from '@/hooks/use-translation';
import { sumPrices } from '@/lib/shopping';
import type {
    ShoppingEntry,
    ShoppingMatches,
    ShoppingTotals,
    StoreOption,
} from '@/types/queue';

type ShoppingProps = {
    shopping: ShoppingEntry[];
    stores: StoreOption[];
    filters: ShoppingFilters;
    totals: ShoppingTotals;
    queue_on_buy: boolean;
    matches?: ShoppingMatches;
};

export default function Shopping({
    shopping,
    stores,
    filters,
    totals,
    queue_on_buy,
    matches,
}: ShoppingProps) {
    const { t, number } = useTranslation();
    // With a search in progress (?match=), the form comes back open.
    const [isAdding, setIsAdding] = useState(matches !== undefined);
    const selection = useSelection();

    const pending = shopping.filter((item) => !item.bought);
    const buyNow = pending.filter((item) => item.is_priority);
    const wishlist = pending.filter((item) => !item.is_priority);
    const bought = shopping.filter((item) => item.bought);
    const selected = pending.filter((item) => selection.isSelected(item.id));
    const isFiltered = Boolean(filters.store || filters.q);
    const isSelectionMode = selected.length > 0;

    return (
        <div className="flex flex-col gap-8">
            <Head title={t('Compras')} />

            <ShoppingHeader
                totals={totals}
                queueOnBuy={queue_on_buy}
                isAdding={isAdding}
                onToggleAdding={() => setIsAdding(!isAdding)}
                onSelectAll={() =>
                    selection.select(pending.map((item) => item.id))
                }
            />

            {isAdding && (
                <AddItemDialog
                    stores={stores}
                    storeFilter={filters.store}
                    matches={matches}
                    onClose={() => setIsAdding(false)}
                />
            )}

            <ShoppingToolbar stores={stores} filters={filters} />

            {shopping.length === 0 && (
                <p className="text-body font-semibold text-muted">
                    {isFiltered
                        ? t('Nenhum item com esses filtros.')
                        : t('Sua lista de compras está vazia.')}
                </p>
            )}

            {buyNow.length > 0 && (
                <ShoppingGroup
                    title={t('Para comprar agora · :count', {
                        count: number(buyNow.length),
                    })}
                    subtotalCents={sumPrices(buyNow)}
                    items={buyNow}
                    isSelectionMode={isSelectionMode}
                    isSelected={selection.isSelected}
                    onToggleSelect={selection.toggle}
                />
            )}

            {buyNow.length === 0 && pending.length > 0 && !isFiltered && (
                <p className="rounded-md border border-dashed border-strong px-5 py-4 text-body font-semibold text-muted">
                    {t(
                        'Para comprar agora, abra o menu ⋯ de um item e escolha "Marcar para comprar agora".',
                    )}
                </p>
            )}

            {wishlist.length > 0 && (
                <ShoppingGroup
                    title={t('Lista de desejos · :count', {
                        count: number(wishlist.length),
                    })}
                    subtotalCents={sumPrices(wishlist)}
                    items={wishlist}
                    isSelectionMode={isSelectionMode}
                    isSelected={selection.isSelected}
                    onToggleSelect={selection.toggle}
                />
            )}

            {bought.length > 0 && <BoughtSection items={bought} />}

            {selected.length > 0 && (
                <SelectionBar items={selected} onClear={selection.clear} />
            )}
        </div>
    );
}

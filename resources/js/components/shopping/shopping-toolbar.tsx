import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Input, Segmented } from '@/components/form';
import { PillSelect } from '@/components/library/pill-select';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';
import { index } from '@/routes/shopping';
import type { Option } from '@/types';
import type { StoreOption } from '@/types/queue';

export type ShoppingFilters = {
    store: string | null;
    q: string | null;
    sort: string | null;
};

const SORT_OPTIONS: { value: string; label: TranslationKey }[] = [
    { value: '', label: 'Ordem de adição' },
    { value: 'recent', label: 'Mais recentes' },
    { value: 'title', label: 'Título (A–Z)' },
    { value: 'price_asc', label: 'Menor preço' },
    { value: 'price_desc', label: 'Maior preço' },
];

const SEARCH_DELAY_MS = 300;

export function ShoppingToolbar({
    stores,
    filters,
}: {
    stores: StoreOption[];
    filters: ShoppingFilters;
}) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.q ?? '');
    const allCount = stores.reduce((sum, store) => sum + store.count, 0);
    const sortOptions: Option[] = SORT_OPTIONS.map((option) => ({
        value: option.value,
        label: t(option.label),
    }));

    function filterBy(change: Partial<ShoppingFilters>) {
        const next = { ...filters, ...change };
        const query = Object.fromEntries(
            Object.entries(next).filter(([, value]) => value),
        );

        router.get(index.url(), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    // Search with a typing pause: it does not reload on every keystroke.
    useEffect(() => {
        if (search.trim() === (filters.q ?? '')) {
            return;
        }

        const timer = setTimeout(
            () => filterBy({ q: search.trim() || null }),
            SEARCH_DELAY_MS,
        );

        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    return (
        <div className="flex flex-wrap items-end justify-between gap-3">
            <Segmented
                label={t('Onde comprar')}
                value={filters.store ?? ''}
                onChange={(store) => filterBy({ store: store || null })}
                options={[
                    { value: '', label: t('Todos'), count: allCount },
                    ...stores.filter(
                        (store) =>
                            store.count > 0 || store.value === filters.store,
                    ),
                ]}
            />
            <div className="flex flex-wrap items-center gap-2.5">
                <Input
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder={t('Buscar por título ou autor')}
                    aria-label={t('Buscar na lista')}
                    className="w-60"
                />
                <PillSelect
                    label={t('Ordenar')}
                    value={filters.sort ?? ''}
                    options={sortOptions}
                    onChange={(sort) => filterBy({ sort: sort || null })}
                />
            </div>
        </div>
    );
}

import type { RefObject } from 'react';
import { Kbd } from '@/components/app-sidebar';
import { Input, Segmented } from '@/components/form';
import { PillSelect } from '@/components/library/pill-select';
import { type Status, STATUS_LABELS } from '@/components/status';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';
import type { Option, Shelf } from '@/types';

export type LibraryFilters = {
    q: string;
    genre: string;
    shelf: string | null;
    sort: string;
};

const STATUS_ORDER: Status[] = ['reading', 'want_to_read', 'read', 'abandoned'];

const SORTS: { value: string; label: TranslationKey }[] = [
    { value: 'recent', label: 'recentes' },
    { value: 'title', label: 'título' },
    { value: 'rating', label: 'avaliação' },
];

export function LibraryControls({
    shelves,
    filters,
    genres,
    search,
    searchRef,
    showSort,
    onSearch,
    onFilter,
}: {
    shelves: Shelf[];
    filters: LibraryFilters;
    genres: string[];
    search: string;
    searchRef: RefObject<HTMLInputElement | null>;
    showSort: boolean;
    onSearch: (value: string) => void;
    onFilter: (changes: Partial<LibraryFilters>) => void;
}) {
    const { t, translateText } = useTranslation();

    const statusOptions = STATUS_ORDER.map((status) => ({
        value: status,
        label: t(STATUS_LABELS[status]),
        count: shelves.find((shelf) => shelf.value === status)?.count ?? 0,
    }));

    const genreOptions: Option[] = [
        { value: '', label: t('todos') },
        ...genres.map((genre) => ({
            value: genre,
            label: translateText(genre),
        })),
    ];

    const sortOptions: Option[] = SORTS.map((sort) => ({
        value: sort.value,
        label: t(sort.label),
    }));

    return (
        <div className="flex flex-wrap items-center gap-3">
            <div className="max-w-full overflow-x-auto">
                <Segmented
                    value={filters.shelf ?? ''}
                    onChange={(status) =>
                        onFilter({
                            shelf: status === filters.shelf ? null : status,
                        })
                    }
                    options={statusOptions}
                />
            </div>
            <div className="flex-1" />
            <div className="relative w-88 max-w-full">
                <Input
                    ref={searchRef}
                    type="search"
                    aria-label={t('Buscar')}
                    value={search}
                    onChange={(event) => onSearch(event.target.value)}
                    placeholder={t('Buscar por título, autor ou ISBN')}
                    className="pr-14"
                />
                <span className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 max-md:hidden">
                    <Kbd>⌘F</Kbd>
                </span>
            </div>
            <PillSelect
                label={t('Gênero')}
                value={filters.genre}
                options={genreOptions}
                onChange={(genre) => onFilter({ genre })}
            />
            {showSort && (
                <PillSelect
                    label={t('Ordenar')}
                    value={filters.sort}
                    options={sortOptions}
                    onChange={(sort) => onFilter({ sort })}
                />
            )}
        </div>
    );
}

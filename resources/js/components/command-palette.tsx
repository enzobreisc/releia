import { router } from '@inertiajs/react';
import { useId, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { PaletteResults } from '@/components/command-palette/palette-results';
import { SearchIcon } from '@/components/icons';
import {
    MIN_SEARCH_LENGTH,
    useLibrarySearch,
} from '@/hooks/use-library-search';
import { useTranslation } from '@/hooks/use-translation';
import { commandItems } from '@/lib/navigation';
import {
    buildPaletteEntries,
    normalizeForMatch,
    type PaletteEntry,
} from '@/lib/palette-entries';

const MAX_QUERY_LENGTH = 100;

type CommandPaletteProps = {
    onClose: () => void;
};

export function CommandPalette({ onClose }: CommandPaletteProps) {
    const [query, setQuery] = useState('');
    const [selected, setSelected] = useState(0);
    const { t } = useTranslation();
    const listboxId = useId();
    const optionPrefix = useId();
    const search = useLibrarySearch(query);

    const screens = commandItems.filter((item) =>
        normalizeForMatch(t(item.title)).includes(
            normalizeForMatch(query.trim()),
        ),
    );
    const entries = buildPaletteEntries(screens, search.books, search.authors);
    const activeIndex = Math.max(0, Math.min(selected, entries.length - 1));
    const activeEntry: PaletteEntry | undefined = entries[activeIndex];
    const optionId = (entry: PaletteEntry) => `${optionPrefix}-${entry.id}`;
    const isSearching = query.trim().length >= MIN_SEARCH_LENGTH;

    function go(href: string) {
        onClose();
        router.visit(href);
    }

    function onKeyDown(event: KeyboardEvent<HTMLInputElement>) {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setSelected(Math.min(activeIndex + 1, entries.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setSelected(Math.max(activeIndex - 1, 0));
        } else if (event.key === 'Enter' && activeEntry) {
            event.preventDefault();
            go(activeEntry.href);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            onClose();
        }
    }

    return (
        <div
            className="fixed inset-0 z-50 flex items-start justify-center scrim px-4 pt-[15vh]"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-label={t('Ir para')}
                className="w-full max-w-lg overflow-hidden rounded-md bg-surface shadow-float"
            >
                <label className="flex items-center gap-3 border-b px-4 text-muted">
                    <SearchIcon />
                    <input
                        autoFocus
                        type="text"
                        maxLength={MAX_QUERY_LENGTH}
                        role="combobox"
                        aria-expanded="true"
                        aria-controls={listboxId}
                        aria-autocomplete="list"
                        aria-activedescendant={
                            activeEntry ? optionId(activeEntry) : undefined
                        }
                        value={query}
                        onChange={(event) => {
                            setQuery(event.target.value);
                            setSelected(0);
                        }}
                        onKeyDown={onKeyDown}
                        placeholder={t('Buscar livros, autores e telas…')}
                        aria-label={t('Buscar livros, autores e telas')}
                        className="h-13 flex-1 bg-transparent text-body font-semibold text-text outline-none placeholder:text-faint"
                    />
                </label>
                <PaletteResults
                    listboxId={listboxId}
                    entries={entries}
                    activeIndex={activeIndex}
                    hasHeadings={isSearching}
                    status={search.status}
                    optionId={optionId}
                    onSelect={go}
                    onHover={setSelected}
                />
            </div>
        </div>
    );
}

import { useId } from 'react';
import { PaletteOption } from '@/components/command-palette/palette-option';
import type { LibrarySearchStatus } from '@/hooks/use-library-search';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';
import {
    PALETTE_KINDS,
    type PaletteEntry,
    type PaletteEntryKind,
} from '@/lib/palette-entries';

const GROUP_TITLES: Record<PaletteEntryKind, TranslationKey> = {
    screen: 'Telas',
    book: 'Livros',
    author: 'Autores',
};

type PaletteResultsProps = {
    listboxId: string;
    entries: PaletteEntry[];
    activeIndex: number;
    hasHeadings: boolean;
    status: LibrarySearchStatus;
    optionId: (entry: PaletteEntry) => string;
    onSelect: (href: string) => void;
    onHover: (index: number) => void;
};

export function PaletteResults({
    listboxId,
    entries,
    activeIndex,
    hasHeadings,
    status,
    optionId,
    onSelect,
    onHover,
}: PaletteResultsProps) {
    const { t, plural } = useTranslation();
    const headingPrefix = useId();
    const messageKey = statusMessageKey(status, entries.length > 0);
    const statusMessage = messageKey === null ? null : t(messageKey);

    return (
        <>
            <ul
                id={listboxId}
                role="listbox"
                aria-label={t('Resultados')}
                className="max-h-96 overflow-y-auto p-2"
            >
                {PALETTE_KINDS.map((kind) => {
                    const group = entries.filter(
                        (entry) => entry.kind === kind,
                    );

                    if (group.length === 0) {
                        return null;
                    }

                    const headingId = `${headingPrefix}-${kind}`;

                    return (
                        <li key={kind} role="presentation">
                            {hasHeadings && (
                                <span
                                    id={headingId}
                                    className="block px-3 pt-2 pb-1 section-label"
                                >
                                    {t(GROUP_TITLES[kind])}
                                </span>
                            )}
                            <ul
                                role="group"
                                aria-labelledby={
                                    hasHeadings ? headingId : undefined
                                }
                            >
                                {group.map((entry) => (
                                    <PaletteOption
                                        key={entry.id}
                                        entry={entry}
                                        domId={optionId(entry)}
                                        isActive={
                                            entries.indexOf(entry) ===
                                            activeIndex
                                        }
                                        onSelect={onSelect}
                                        onHover={() =>
                                            onHover(entries.indexOf(entry))
                                        }
                                    />
                                ))}
                            </ul>
                        </li>
                    );
                })}
                {statusMessage !== null && (
                    <li
                        role="presentation"
                        className="px-3 py-2.5 text-body font-medium text-muted"
                    >
                        {statusMessage}
                    </li>
                )}
            </ul>
            <p role="status" aria-live="polite" className="sr-only">
                {messageKey === null
                    ? plural(entries.length, 'resultado', 'resultados')
                    : statusMessage}
            </p>
        </>
    );
}

function statusMessageKey(
    status: LibrarySearchStatus,
    hasEntries: boolean,
): TranslationKey | null {
    if (status === 'loading') {
        return 'Buscando…';
    }

    if (status === 'failed') {
        return 'Não foi possível buscar agora';
    }

    return hasEntries ? null : 'Nada encontrado';
}

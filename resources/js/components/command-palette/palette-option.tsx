import { useEffect, useRef } from 'react';
import { AuthorAvatar } from '@/components/author-avatar';
import { BookCover } from '@/components/book-cover';
import { useTranslation } from '@/hooks/use-translation';
import type { PaletteEntry } from '@/lib/palette-entries';
import { cn } from '@/lib/utils';

type PaletteOptionProps = {
    entry: PaletteEntry;
    domId: string;
    isActive: boolean;
    onSelect: (href: string) => void;
    onHover: () => void;
};

export function PaletteOption({
    entry,
    domId,
    isActive,
    onSelect,
    onHover,
}: PaletteOptionProps) {
    const ref = useRef<HTMLLIElement>(null);

    useEffect(() => {
        if (isActive) {
            ref.current?.scrollIntoView?.({ block: 'nearest' });
        }
    }, [isActive]);

    return (
        <li
            ref={ref}
            id={domId}
            role="option"
            aria-selected={isActive}
            onClick={() => onSelect(entry.href)}
            onMouseEnter={onHover}
            className={cn(
                'flex w-full cursor-default items-center gap-3 rounded-sm px-3 py-2 text-left text-body font-semibold',
                isActive ? 'bg-active text-text' : 'text-nav',
            )}
        >
            <OptionContent entry={entry} />
        </li>
    );
}

function OptionContent({ entry }: { entry: PaletteEntry }) {
    const { t, plural } = useTranslation();

    if (entry.kind === 'screen') {
        return (
            <>
                <entry.item.icon />
                {t(entry.item.title)}
            </>
        );
    }

    if (entry.kind === 'book') {
        const { book } = entry;

        return (
            <>
                <BookCover
                    src={book.cover_url}
                    title={book.title}
                    className="w-7"
                />
                <span className="flex min-w-0 flex-1 flex-col">
                    <span className="truncate">{book.title}</span>
                    {book.authors && (
                        <span className="truncate text-caption font-medium text-faint">
                            {book.authors}
                        </span>
                    )}
                </span>
                {book.status_label && (
                    <span className="shrink-0 text-label font-semibold text-faint">
                        {book.status_label}
                    </span>
                )}
            </>
        );
    }

    return (
        <>
            <AuthorAvatar
                name={entry.author.name}
                photoUrl={null}
                className="size-7 text-label"
            />
            <span className="min-w-0 flex-1 truncate">{entry.author.name}</span>
            <span className="shrink-0 text-label font-semibold text-faint">
                {plural(entry.author.books_count, 'livro', 'livros')}
            </span>
        </>
    );
}

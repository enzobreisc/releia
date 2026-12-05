import { useState } from 'react';
import type { ReactNode } from 'react';
import { Spine } from '@/components/bookcase/spine';
import { ShelfWall } from '@/components/bookcase/shelf-wall';
import { useTranslation } from '@/hooks/use-translation';
import type { ShelfSection } from '@/lib/shelf/sections';
import { cn } from '@/lib/utils';
import type { SpineBook } from '@/types';

export type ShelfDrag = {
    isDragging: boolean;
    onStart: (bookId: number) => void;
    onEnd: () => void;
    onDrop: (beforeBookId: number | null) => void;
};

export function Shelf({
    section,
    width,
    scale,
    drag,
    onTogglePosture,
    actions,
}: {
    section: ShelfSection;
    width: number;
    scale: number;
    /** Without it the shelf is read-only. */
    drag?: ShelfDrag;
    /** Without it the books cannot be laid down or stood up. */
    onTogglePosture?: (book: SpineBook) => void;
    actions?: ReactNode;
}) {
    const { t, plural, translateText } = useTranslation();
    const [isOver, setIsOver] = useState(false);

    function renderSpine(book: SpineBook) {
        return (
            <Spine
                key={book.id}
                book={book}
                scale={scale}
                drag={
                    drag && {
                        onStart: () => drag.onStart(book.id),
                        onEnd: drag.onEnd,
                        onDropBefore: () => drag.onDrop(book.id),
                    }
                }
                onTogglePosture={
                    onTogglePosture && (() => onTogglePosture(book))
                }
            />
        );
    }

    return (
        <section
            aria-label={section.name ?? t('Estante')}
            onDragOver={(event) => {
                if (drag?.isDragging) {
                    event.preventDefault();
                    setIsOver(true);
                }
            }}
            onDragLeave={() => setIsOver(false)}
            onDrop={(event) => {
                event.preventDefault();
                setIsOver(false);
                drag?.onDrop(null);
            }}
            className={cn(
                'flex flex-col gap-3 rounded-sm',
                isOver && 'inset-ring-primary',
            )}
        >
            {section.name !== null && (
                <header className="flex min-h-10 items-center justify-between gap-3">
                    <div className="flex min-w-0 items-baseline gap-2.5">
                        <h2 className="truncate font-display text-title font-bold">
                            {translateText(section.name)}
                        </h2>
                        <span className="shrink-0 font-mono text-caption text-muted">
                            {plural(section.books.length, 'livro', 'livros')}
                        </span>
                    </div>
                    {actions}
                </header>
            )}
            <ShelfWall
                books={section.books}
                width={width}
                scale={scale}
                renderBook={renderSpine}
                emptyLabel={drag ? t('Arraste livros para cá') : t('(vazio)')}
            />
        </section>
    );
}

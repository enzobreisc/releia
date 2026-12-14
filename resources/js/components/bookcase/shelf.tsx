import { useState } from 'react';
import type { DragEvent, ReactNode } from 'react';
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

/** Makes a whole box accept drops, so a book dropped on empty space goes to its end. */
export function useShelfDrop(drag: ShelfDrag | undefined) {
    const [isOver, setIsOver] = useState(false);

    return {
        isOver,
        dropZoneProps: {
            onDragOver(event: DragEvent<HTMLElement>) {
                if (drag?.isDragging) {
                    event.preventDefault();
                    setIsOver(true);
                }
            },
            onDragLeave: () => setIsOver(false),
            onDrop(event: DragEvent<HTMLElement>) {
                event.preventDefault();
                setIsOver(false);
                drag?.onDrop(null);
            },
        },
    };
}

export function ShelfSpine({
    book,
    scale,
    drag,
    onTogglePosture,
    onScan,
}: {
    book: SpineBook;
    scale: number;
    drag?: ShelfDrag;
    onTogglePosture?: (book: SpineBook) => void;
    onScan?: (book: SpineBook) => void;
}) {
    return (
        <Spine
            book={book}
            scale={scale}
            drag={
                drag && {
                    onStart: () => drag.onStart(book.id),
                    onEnd: drag.onEnd,
                    onDropBefore: () => drag.onDrop(book.id),
                }
            }
            onTogglePosture={onTogglePosture && (() => onTogglePosture(book))}
            onScan={onScan && (() => onScan(book))}
        />
    );
}

export function Shelf({
    section,
    width,
    scale,
    drag,
    onTogglePosture,
    onScan,
    actions,
}: {
    section: ShelfSection;
    width: number;
    scale: number;
    /** Without it the shelf is read-only. */
    drag?: ShelfDrag;
    /** Without it the books cannot be laid down or stood up. */
    onTogglePosture?: (book: SpineBook) => void;
    onScan?: (book: SpineBook) => void;
    actions?: ReactNode;
}) {
    const { t, plural, translateText } = useTranslation();
    const { isOver, dropZoneProps } = useShelfDrop(drag);

    return (
        <section
            aria-label={section.name ?? t('Estante')}
            {...dropZoneProps}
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
                        <span className="shrink-0 text-caption text-muted">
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
                renderBook={(book) => (
                    <ShelfSpine
                        key={book.id}
                        book={book}
                        scale={scale}
                        drag={drag}
                        onTogglePosture={onTogglePosture}
                        onScan={onScan}
                    />
                )}
                emptyLabel={drag ? t('Arraste livros para cá') : t('(vazio)')}
            />
        </section>
    );
}

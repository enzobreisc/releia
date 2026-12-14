import {
    ShelfSpine,
    useShelfDrop,
    type ShelfDrag,
} from '@/components/bookcase/shelf';
import { useTranslation } from '@/hooks/use-translation';
import type { ShelfSection } from '@/lib/shelf/sections';
import { cn } from '@/lib/utils';
import type { SpineBook } from '@/types';

export function ShelfTray({
    section,
    scale,
    drag,
    onTogglePosture,
    onScan,
}: {
    section: ShelfSection;
    scale: number;
    drag?: ShelfDrag;
    onTogglePosture?: (book: SpineBook) => void;
    onScan?: (book: SpineBook) => void;
}) {
    const { t, plural } = useTranslation();
    const { isOver, dropZoneProps } = useShelfDrop(drag);
    const isEmpty = section.books.length === 0;

    if (isEmpty && !drag?.isDragging) {
        return null;
    }

    if (isEmpty) {
        return (
            <section
                aria-label={t('Sem prateleira')}
                {...dropZoneProps}
                className={cn(
                    'flex justify-center rounded-sm border border-dashed border-border px-3 py-2',
                    isOver && 'inset-ring-primary',
                )}
            >
                <p className="text-caption font-semibold text-muted">
                    {t('Soltar aqui para tirar da prateleira')}
                </p>
            </section>
        );
    }

    return (
        <section
            aria-label={t('Sem prateleira')}
            {...dropZoneProps}
            className={cn(
                'flex flex-col gap-3 rounded-sm border border-dashed border-border p-3',
                isOver && 'inset-ring-primary',
            )}
        >
            <header className="flex items-baseline gap-2.5">
                <h2 className="text-caption font-semibold text-muted">
                    {t('Sem prateleira')}
                </h2>
                <span className="text-caption text-faint">
                    {plural(section.books.length, 'livro', 'livros')}
                </span>
            </header>
            <div className="flex flex-wrap items-end gap-1">
                {section.books.map((book) => (
                    <ShelfSpine
                        key={book.id}
                        book={book}
                        scale={scale}
                        drag={drag}
                        onTogglePosture={onTogglePosture}
                        onScan={onScan}
                    />
                ))}
            </div>
        </section>
    );
}

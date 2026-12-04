import { router } from '@inertiajs/react';
import { buttonClass } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { store } from '@/routes/queue';
import { destroy as removeBook } from '@/routes/queue/books';

/** Removing a book from the queue shows a notice that offers undo. */
export function QueueButton({
    bookId,
    position,
    className,
}: {
    bookId: number;
    position: number | null;
    className?: string;
}) {
    const { t, ordinal } = useTranslation();
    const queued = position !== null;

    return (
        <button
            type="button"
            aria-pressed={queued}
            title={queued ? t('Remover da fila') : t('Pôr no fim da fila')}
            onClick={() =>
                queued
                    ? router.delete(removeBook(bookId).url, {
                          preserveScroll: true,
                      })
                    : router.post(
                          store.url(),
                          { book_id: bookId },
                          { preserveScroll: true },
                      )
            }
            className={buttonClass({
                variant: 'secondary',
                size: 'sm',
                className: cn('self-start', className),
            })}
        >
            {queued
                ? t('na fila · :position', { position: ordinal(position) })
                : t('+ fila')}
        </button>
    );
}

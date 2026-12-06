import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { Button } from '@/components/form';
import { QueueButton } from '@/components/queue-button';
import { isStatus, STATUS_LABELS } from '@/components/status';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { show } from '@/routes/books';
import type { LibraryBook } from '@/types';

type Translation = Pick<ReturnType<typeof useTranslation>, 't' | 'number'>;

/** The text after the status: progress, page, planned length or rating, when known. */
function statusDetail(
    book: LibraryBook,
    { t, number }: Translation,
): string | null {
    switch (book.status) {
        case 'reading':
            return book.percent === null ? null : `${number(book.percent)}%`;
        case 'want_to_read':
            return book.pages === null
                ? null
                : t(':pages pág.', { pages: number(book.pages) });
        case 'abandoned':
            return book.current_page > 0
                ? t('pág. :page', { page: book.current_page })
                : null;
        case 'read':
            return book.rating === null
                ? null
                : t('Nota :rating', { rating: book.rating });
        default:
            return null;
    }
}

export function LibraryCard({
    book,
    onLogReading,
}: {
    book: LibraryBook;
    onLogReading: (bookId: number) => void;
}) {
    const translation = useTranslation();
    const { t, ordinal, number } = translation;
    const status = isStatus(book.status) ? book.status : null;
    const detail = statusDetail(book, translation);
    const isReading = status === 'reading';
    const rereadCount = book.readings_count ?? 0;

    return (
        <article className="group relative flex min-w-0 flex-col gap-2.5">
            <div className="relative">
                <BookCover
                    src={book.cover_url}
                    title={book.title}
                    className="w-full"
                />
                {rereadCount > 1 && (
                    <span className="absolute top-2 left-2 rounded-full bg-bg/85 px-2 py-0.75 font-mono text-label text-text">
                        ↻ {number(rereadCount)}
                    </span>
                )}
                {book.queue_position !== null && (
                    <span className="absolute top-2 right-2 rounded-full bg-bg px-2 py-0.75 font-mono text-caption text-link">
                        {ordinal(book.queue_position)}
                    </span>
                )}
                <div className="absolute inset-x-2.5 bottom-2.5 z-10 opacity-0 transition group-focus-within:opacity-100 group-hover:opacity-100 pointer-coarse:opacity-100">
                    {isReading && (
                        <Button
                            size="sm"
                            className="w-full"
                            onClick={() => onLogReading(book.id)}
                        >
                            {t('Registrar leitura')}
                        </Button>
                    )}
                    {status === 'want_to_read' && (
                        <QueueButton
                            bookId={book.id}
                            position={book.queue_position}
                            className="w-full justify-center"
                        />
                    )}
                </div>
            </div>
            <div className="flex min-w-0 flex-col gap-0.75">
                <Link
                    href={show.url(book.id)}
                    className="block truncate text-body font-bold text-text after:absolute after:inset-0 focus-visible:outline-none"
                >
                    {book.title}
                </Link>
                <p className="truncate text-caption font-medium text-muted">
                    {book.authors || t('Autor desconhecido')}
                </p>
                <p
                    className={cn(
                        'min-h-[1lh] truncate text-caption',
                        isReading ? 'text-link' : 'text-muted',
                    )}
                >
                    {status && (
                        <span className="font-bold">
                            {t(STATUS_LABELS[status])}
                        </span>
                    )}
                    {status && detail && ' · '}
                    {detail}
                </p>
            </div>
        </article>
    );
}

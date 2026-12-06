import { Link, router } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { Button, buttonClass } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { start } from '@/routes/books';
import { index as queueIndex } from '@/routes/queue';
import type { QueuedBook } from '@/types';

export function QueuePreview({
    queue,
    pagesPerDay,
}: {
    queue: QueuedBook[];
    pagesPerDay: number | null;
}) {
    const { t } = useTranslation();

    return (
        <section className="flex min-w-0 flex-col gap-4">
            <div className="flex items-baseline justify-between gap-3">
                <h2 className="font-display text-title font-semibold">
                    {t('A seguir')}
                </h2>
                <Link
                    href={queueIndex.url()}
                    className={buttonClass({ variant: 'text', size: 'sm' })}
                >
                    {t('Ver fila')}
                </Link>
            </div>
            {queue.length === 0 ? (
                <div className="flex flex-col gap-2">
                    <p className="text-body font-bold">
                        {t('A fila está vazia')}
                    </p>
                    <Link
                        href={queueIndex.url()}
                        className="text-caption font-bold text-link hover:underline"
                    >
                        {t('Escolher o próximo')}
                    </Link>
                </div>
            ) : (
                <ul className="flex flex-col gap-4">
                    {queue.map((book) => (
                        <QueueRow
                            key={book.book_id}
                            book={book}
                            pagesPerDay={pagesPerDay}
                        />
                    ))}
                </ul>
            )}
        </section>
    );
}

function QueueRow({
    book,
    pagesPerDay,
}: {
    book: QueuedBook;
    pagesPerDay: number | null;
}) {
    const { t, plural, number } = useTranslation();
    const days =
        book.pages !== null && pagesPerDay
            ? Math.max(1, Math.ceil(book.pages / pagesPerDay))
            : null;
    const details = [
        book.authors,
        book.pages === null
            ? null
            : t(':pages pág.', { pages: number(book.pages) }),
        days === null
            ? null
            : t('cerca de :duration', {
                  duration: plural(days, 'dia', 'dias'),
              }),
    ].filter(Boolean);

    return (
        <li className="flex items-center gap-4">
            <BookCover
                src={book.cover_url}
                title={book.title}
                author={book.authors}
                className="w-16"
            />
            <div className="flex min-w-0 flex-1 flex-col gap-1">
                <span className="truncate text-body font-semibold">
                    {book.title}
                </span>
                <span className="truncate text-caption font-medium text-muted">
                    {details.join(' · ')}
                </span>
            </div>
            <Button
                variant="secondary"
                size="sm"
                onClick={() => router.post(start(book.book_id).url)}
            >
                {t('Começar leitura')}
            </Button>
        </li>
    );
}

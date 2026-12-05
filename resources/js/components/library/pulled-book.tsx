import { Link } from '@inertiajs/react';
import { ShelfPlank } from '@/components/bookcase/shelf-wall';
import { cardClass } from '@/components/card';
import { Button, buttonClass, Chip } from '@/components/form';
import { Book3D } from '@/components/library/book-3d';
import { isStatus, STATUS_LABELS } from '@/components/status';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/books';
import type { LibraryBook } from '@/types';

/** The book taken out of the year shelf: its 3D copy, its facts and the two actions that matter. */
export function PulledBook({
    book,
    onLogReading,
}: {
    book: LibraryBook;
    onLogReading: (bookId: number) => void;
}) {
    const { t, number } = useTranslation();
    const status = isStatus(book.status) ? book.status : null;
    const isReading = status === 'reading';
    const publication = [book.publisher, book.published_year]
        .filter(Boolean)
        .join(' · ');

    return (
        <section
            aria-label={book.title}
            className={cardClass(
                'grid grid-cols-[minmax(0,1fr)_minmax(0,22rem)] items-end gap-10 p-6 transition-transform duration-300 motion-reduce:transition-none starting:translate-y-6 max-md:grid-cols-1',
            )}
        >
            <div className="flex flex-col">
                <div className="flex h-100 items-end justify-center">
                    <Book3D book={book} />
                </div>
                <ShelfPlank />
            </div>
            <div className="flex flex-col gap-5">
                <div className="flex flex-col gap-2.5">
                    {status && (
                        <Chip
                            tone={isReading ? 'accent' : 'neutral'}
                            className="self-start"
                        >
                            {t(STATUS_LABELS[status])}
                        </Chip>
                    )}
                    {publication !== '' && (
                        <p className="text-caption text-muted">{publication}</p>
                    )}
                </div>
                <div className="flex flex-col gap-2">
                    <h3 className="font-display text-display font-bold text-balance">
                        {book.title}
                    </h3>
                    <p className="text-body text-muted">
                        {book.authors || t('Autor desconhecido')}
                    </p>
                </div>
                {isReading && book.percent !== null && (
                    <div className="flex flex-col gap-2">
                        <p className="text-body font-semibold text-text">
                            {book.pages === null
                                ? t('pág. :page', {
                                      page: number(book.current_page),
                                  })
                                : t('pág. :page de :pages', {
                                      page: number(book.current_page),
                                      pages: number(book.pages),
                                  })}
                        </p>
                        <div className="h-1.5 overflow-hidden rounded-full bg-active">
                            <div
                                className="h-full rounded-full bg-accent"
                                style={{ width: `${book.percent}%` }}
                            />
                        </div>
                        <p className="text-caption text-muted">
                            {t(':percent% lido', { percent: book.percent })}
                        </p>
                    </div>
                )}
                {status === 'read' && book.rating !== null && (
                    <p className="text-body text-secondary">
                        {t('Nota :rating', { rating: book.rating })}
                    </p>
                )}
                <div className="flex flex-wrap gap-2.5">
                    <Link href={show.url(book.id)} className={buttonClass()}>
                        {t('Abrir livro')}
                    </Link>
                    {isReading && (
                        <Button
                            variant="secondary"
                            onClick={() => onLogReading(book.id)}
                        >
                            {t('Registrar leitura')}
                        </Button>
                    )}
                </div>
            </div>
        </section>
    );
}

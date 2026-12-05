import { ProgressBar } from '@/components/reading-progress';
import { useTranslation } from '@/hooks/use-translation';
import type { AuthorShelfBook } from '@/types';

export function ShelfBookDetails({ book }: { book: AuthorShelfBook }) {
    const { t, shortDate } = useTranslation();

    if (book.status === 'read') {
        const dates = [book.started_at, book.finished_at]
            .filter((date): date is string => date !== null)
            .map(shortDate)
            .join(' → ');

        return (
            <span className="flex flex-wrap gap-x-4 gap-y-1 text-label text-muted">
                {book.rating !== null && (
                    <span className="font-semibold text-secondary">
                        {t('nota :rating', { rating: book.rating })}
                    </span>
                )}
                {dates !== '' && <span className="tabular-nums">{dates}</span>}
            </span>
        );
    }

    if (book.status === 'reading') {
        return (
            <span className="flex max-w-sm flex-col gap-1.5 text-label text-muted">
                <ProgressBar percent={book.percent} />
                <span className="flex flex-wrap gap-x-4 gap-y-1">
                    <span className="tabular-nums">
                        {book.pages === null
                            ? t('pág. :page', { page: book.current_page })
                            : t('pág. :page de :pages', {
                                  page: book.current_page,
                                  pages: book.pages,
                              })}
                    </span>
                    {book.started_at !== null && (
                        <span>
                            {t('desde :date', {
                                date: shortDate(book.started_at),
                            })}
                        </span>
                    )}
                </span>
            </span>
        );
    }

    return null;
}

import { router } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { quickLog } from '@/routes';
import { reread } from '@/routes/books';
import type { BookCard } from '@/types';
import { ScanNextLink } from './scan-next-link';

export function OwnedPhase({ book }: { book: BookCard }) {
    const { t } = useTranslation();

    function readAgain() {
        router.post(
            reread.url(book.id),
            { status: 'reading' },
            { onSuccess: () => router.visit(quickLog.url()) },
        );
    }

    return (
        <div className="flex flex-1 flex-col gap-5.5">
            <div className="flex flex-col gap-0.5 rounded-sm border border-warn-line bg-warn-fill px-4 py-3.5">
                <strong className="text-body text-warn">
                    {t('Você já tem este livro')}
                </strong>
                <span className="text-caption text-secondary">
                    {t(':title já está na biblioteca.', { title: book.title })}
                </span>
            </div>

            <div className="flex items-end gap-4.5">
                <BookCover
                    src={book.cover_url}
                    title={book.title}
                    className="w-28"
                />
                <div className="flex min-w-0 flex-col gap-1">
                    <h2 className="font-display text-heading font-bold">
                        {book.title}
                    </h2>
                    <span className="text-body text-secondary">
                        {book.authors}
                    </span>
                    <span className="text-caption text-muted">
                        {book.status_label}
                        {book.rating !== null &&
                            ` · ${t('nota :rating', { rating: book.rating })}`}
                    </span>
                </div>
            </div>

            <div className="mt-auto flex flex-col gap-2">
                <Button size="lg" onClick={readAgain}>
                    {t('Ler de novo')}
                </Button>
                <ScanNextLink variant="secondary" label={t('Escanear outro')} />
            </div>
        </div>
    );
}

import { Link, router } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { IconButton } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { show as bookShow } from '@/routes/books';
import { destroy as unpinBook } from '@/routes/profile/pins';
import type { PinnedBook } from './types';

export function PinnedCover({
    book,
    organizing,
}: {
    book: PinnedBook;
    organizing: boolean;
}) {
    const { t } = useTranslation();

    return (
        <div className="relative">
            <Link
                href={bookShow.url(book.id)}
                title={book.title}
                className="block"
            >
                <BookCover
                    src={book.cover_url}
                    title={book.title}
                    className="w-16"
                />
            </Link>
            {organizing && (
                <IconButton
                    label={t('Desafixar :title', { title: book.title })}
                    size="sm"
                    onClick={() =>
                        router.delete(unpinBook.url(book.id), {
                            preserveScroll: true,
                        })
                    }
                    className="absolute -top-2 -right-2 shadow-float"
                >
                    ×
                </IconButton>
            )}
        </div>
    );
}

import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { ShelfBookDetails } from '@/components/author/shelf-book-details';
import { StatusBadge } from '@/components/status';
import { useTranslation } from '@/hooks/use-translation';
import { show as bookShow } from '@/routes/books';
import type { AuthorShelfBook } from '@/types';

export function ShelfBookRow({ book }: { book: AuthorShelfBook }) {
    const { t } = useTranslation();
    const facts = [
        book.published_year,
        book.pages === null ? null : t(':pages págs', { pages: book.pages }),
    ].filter((fact) => fact !== null);

    return (
        <Link
            href={bookShow.url(book.id)}
            className="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-5 py-5 hover:bg-active max-md:gap-4"
        >
            <BookCover
                src={book.cover_url}
                title={book.title}
                className="w-20"
            />
            <span className="flex min-w-0 flex-col gap-2">
                <span className="font-display text-title font-extrabold break-words">
                    {book.title}
                </span>
                {facts.length > 0 && (
                    <span className="text-label font-semibold text-muted tabular-nums">
                        {facts.join(' · ')}
                    </span>
                )}
                {book.status && book.status_label && (
                    <StatusBadge
                        status={book.status}
                        label={book.status_label}
                    />
                )}
                <ShelfBookDetails book={book} />
            </span>
        </Link>
    );
}

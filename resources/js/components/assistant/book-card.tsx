import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { show } from '@/routes/books';
import type { AssistantBook } from '@/types';

export function BookCard({ book }: { book: AssistantBook }) {
    return (
        <Link
            href={show.url(book.id)}
            className="flex w-36 flex-col gap-2.5 rounded-md bg-surface p-2.5 inset-ring inset-ring-border transition-colors hover:bg-active focus-visible:outline-2 focus-visible:outline-accent"
        >
            <BookCover
                src={book.cover_url}
                title={book.title}
                className="w-full"
            />
            <span className="flex min-w-0 flex-col gap-0.5">
                <span className="line-clamp-2 text-body font-semibold text-text">
                    {book.title}
                </span>
                {book.authors && (
                    <span className="truncate text-caption text-muted">
                        {book.authors}
                    </span>
                )}
                {book.status_label && (
                    <span className="truncate text-caption text-muted">
                        {book.status_label}
                    </span>
                )}
            </span>
        </Link>
    );
}

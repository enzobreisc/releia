import { BookCover } from '@/components/book-cover';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { AuthorIndexBook } from '@/types';

const COVER_LIMIT = 8;

export function AuthorCovers({
    books,
    owned,
}: {
    books: AuthorIndexBook[];
    owned: number;
}) {
    const { t } = useTranslation();

    return (
        <span
            role="img"
            aria-label={t(':count livros na biblioteca', { count: owned })}
            className="hidden h-10 items-end gap-0.5 md:flex"
        >
            {books.slice(0, COVER_LIMIT).map((book) => (
                <BookCover
                    key={book.id}
                    src={book.cover_url}
                    title={book.title}
                    className={cn('w-6.5', !book.is_read && 'opacity-45')}
                />
            ))}
        </span>
    );
}

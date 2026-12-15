import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { SectionTitle } from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/books';
import type { LibraryBook } from '@/types';

export type RecentBook = Pick<
    LibraryBook,
    'id' | 'title' | 'authors' | 'cover_url'
>;

export function RecentlyAdded({ books }: { books: RecentBook[] }) {
    const { t } = useTranslation();

    if (books.length === 0) {
        return null;
    }

    return (
        <section className="flex flex-col gap-3">
            <SectionTitle>{t('Adicionados recentemente')}</SectionTitle>
            <ul className="flex flex-wrap gap-3">
                {books.map((book) => (
                    <li key={book.id}>
                        <Link
                            href={show.url(book.id)}
                            title={book.title}
                            className="block"
                        >
                            <BookCover
                                src={book.cover_url}
                                title={book.title}
                                author={book.authors}
                                className="w-20"
                            />
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}

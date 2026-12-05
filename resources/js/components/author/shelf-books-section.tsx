import { ShelfBookRow } from '@/components/author/shelf-book-row';
import { SectionTitle } from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import type { AuthorShelfBook } from '@/types';

export function ShelfBooksSection({ books }: { books: AuthorShelfBook[] }) {
    const { t } = useTranslation();

    return (
        <section className="flex flex-col gap-4">
            <SectionTitle>
                {t('Na sua biblioteca · :count', { count: books.length })}
            </SectionTitle>
            <ul className="flex flex-col divide-y divide-border">
                {books.map((book) => (
                    <li key={book.id}>
                        <ShelfBookRow book={book} />
                    </li>
                ))}
            </ul>
        </section>
    );
}

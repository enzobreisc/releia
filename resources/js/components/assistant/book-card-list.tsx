import type { AssistantBook } from '@/types';
import { BookCard } from './book-card';

export function BookCardList({ books }: { books: AssistantBook[] }) {
    if (books.length === 0) {
        return null;
    }

    return (
        <ul className="flex snap-x gap-3 overflow-x-auto pb-1 sm:flex-wrap sm:overflow-visible">
            {books.map((book) => (
                <li key={book.id} className="shrink-0 snap-start">
                    <BookCard book={book} />
                </li>
            ))}
        </ul>
    );
}

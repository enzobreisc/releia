import { useState } from 'react';
import type { LibraryBook, SpineBook } from '@/types';

export type SpineScanQueue = {
    position: number;
    total: number;
    hasNext: boolean;
    advance: () => void;
};

type SpineScanSession = {
    books: SpineBook[];
    index: number;
};

function withoutPhoto(books: LibraryBook[]): LibraryBook[] {
    return books.filter((book) => book.spine_url === null);
}

/** The queue is frozen when it starts, so saving a photo does not shift the progress count. */
export function useSpineScan(books: LibraryBook[]) {
    const [session, setSession] = useState<SpineScanSession | null>(null);

    function startQueue() {
        const missing = withoutPhoto(books);

        if (missing.length > 0) {
            setSession({ books: missing, index: 0 });
        }
    }

    function startWithBook(bookId: number) {
        const book = books.find(({ id }) => id === bookId);

        if (book === undefined) {
            return;
        }

        const missing = withoutPhoto(books);
        const index = missing.findIndex(({ id }) => id === bookId);

        setSession(
            index === -1
                ? { books: [book], index: 0 }
                : { books: missing, index },
        );
    }

    function advance() {
        setSession((current) => {
            if (current === null || current.index + 1 >= current.books.length) {
                return null;
            }

            return { ...current, index: current.index + 1 };
        });
    }

    const current = session?.books[session.index] ?? null;
    const queue: SpineScanQueue | null =
        session === null || session.books.length < 2
            ? null
            : {
                  position: session.index + 1,
                  total: session.books.length,
                  hasNext: session.index + 1 < session.books.length,
                  advance,
              };

    return {
        current,
        queue,
        startQueue,
        startWithBook,
        close: () => setSession(null),
        advance,
    };
}

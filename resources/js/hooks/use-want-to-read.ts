import { router } from '@inertiajs/react';
import { useState } from 'react';
import type { Work } from '@/hooks/use-author-works';
import { store } from '@/routes/books';

export type WantToRead = {
    isAdding: boolean;
    error: string | null;
    add: () => void;
};

/** Adds a work missing from the library as "Quero ler", through the same route as the add form. */
export function useWantToRead(work: Work, authorName: string): WantToRead {
    const [isAdding, setIsAdding] = useState(false);
    const [error, setError] = useState<string | null>(null);

    function add() {
        setIsAdding(true);
        setError(null);

        router.post(
            store.url(),
            {
                title: work.title,
                authors: [authorName],
                isbn_13: work.isbn_13,
                published_year: work.year,
                cover_url: work.cover_url,
                status: 'want_to_read',
            },
            {
                onError: (errors) => {
                    setIsAdding(false);
                    setError(Object.values(errors)[0] ?? null);
                },
            },
        );
    }

    return { isAdding, error, add };
}

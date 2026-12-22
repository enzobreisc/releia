import { useEffect, useState } from 'react';
import { useDebouncer } from '@/hooks/use-debouncer';
import { JSON_HEADERS } from '@/lib/http';
import { search as searchRoute } from '@/routes';
import type { SearchResults } from '@/types';

export const MIN_SEARCH_LENGTH = 2;
const SEARCH_DELAY_MS = 200;

export type LibrarySearchStatus = 'idle' | 'loading' | 'ready' | 'failed';

type Settled = { term: string; results: SearchResults | null };

const NO_RESULTS: SearchResults = { books: [], authors: [] };

/**
 * Books and authors matching the term, fetched after a pause in typing. Each new term
 * aborts the previous request, and a settled answer only counts for the term it was asked for.
 */
export function useLibrarySearch(query: string): SearchResults & {
    status: LibrarySearchStatus;
} {
    const term = query.trim();
    const isSearchable = term.length >= MIN_SEARCH_LENGTH;
    const debouncer = useDebouncer(SEARCH_DELAY_MS);
    const [settled, setSettled] = useState<Settled | null>(null);

    useEffect(() => {
        if (!isSearchable) {
            return;
        }

        const controller = new AbortController();

        debouncer.schedule(() => {
            fetch(searchRoute.url({ query: { q: term } }), {
                headers: JSON_HEADERS,
                signal: controller.signal,
            })
                .then((response) => {
                    if (!response.ok) {
                        throw new Error(`Search failed: ${response.status}`);
                    }

                    return response.json() as Promise<SearchResults>;
                })
                .then((results) => setSettled({ term, results }))
                .catch(() => {
                    if (!controller.signal.aborted) {
                        setSettled({ term, results: null });
                    }
                });
        });

        return () => {
            debouncer.cancel();
            controller.abort();
        };
    }, [term, isSearchable, debouncer]);

    if (!isSearchable) {
        return { ...NO_RESULTS, status: 'idle' };
    }

    if (settled?.term !== term) {
        return { ...NO_RESULTS, status: 'loading' };
    }

    return settled.results === null
        ? { ...NO_RESULTS, status: 'failed' }
        : { ...settled.results, status: 'ready' };
}

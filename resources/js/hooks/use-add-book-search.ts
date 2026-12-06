import { router } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { useExplainedError } from '@/hooks/use-explained-error';
import { useTranslation } from '@/hooks/use-translation';
import { create as addBook } from '@/routes/books';
import type { Candidate } from '@/types';

export type BookSearch = {
    term: string;
    termError: string | undefined;
    publisherFilter: string;
    searching: boolean;
    isShowingResults: boolean;
    setTerm: (term: string) => void;
    setPublisherFilter: (publisherFilter: string) => void;
    submit: (event: FormEvent) => void;
};

type ShownSearch = { query: string; publisher: string };

type BookSearchCallbacks = {
    onBeforeSearch: () => void;
    onPublisherMatch: (workKey: string) => void;
};

export function useAddBookSearch(
    shown: ShownSearch,
    callbacks: BookSearchCallbacks,
): BookSearch {
    const { t } = useTranslation();
    const [term, setTermValue] = useState(shown.query);
    const termError = useExplainedError();
    const [publisherFilter, setPublisherFilter] = useState(shown.publisher);
    const [searching, setSearching] = useState(false);
    const isShowingResults =
        !searching &&
        shown.query !== '' &&
        term.trim() === shown.query &&
        publisherFilter.trim() === shown.publisher;

    function setTerm(value: string) {
        setTermValue(value);
        termError.clear();
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        if (term.trim() === '') {
            termError.explain('term', t('Escreva o ISBN ou o título.'));

            return;
        }

        callbacks.onBeforeSearch();
        router.get(
            addBook.url(),
            {
                q: term.trim() || undefined,
                publisher: publisherFilter.trim() || undefined,
            },
            {
                preserveState: true,
                replace: true,
                onStart: () => setSearching(true),
                onFinish: () => setSearching(false),
                onSuccess: (page) => {
                    const first = (page.props.results as Candidate[])[0];

                    if (publisherFilter.trim() && first?.work_key) {
                        callbacks.onPublisherMatch(first.work_key);
                    }
                },
            },
        );
    }

    return {
        term,
        termError: termError.message,
        publisherFilter,
        searching,
        isShowingResults,
        setTerm,
        setPublisherFilter,
        submit,
    };
}

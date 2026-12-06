import { router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useRef, useState } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { focusField } from '@/lib/focus-field';
import { store as storeShopping } from '@/routes/shopping';
import type { Option } from '@/types';
import type { Candidate } from '@/types/library';
import type { ShoppingMatches } from '@/types/queue';

export type AddItemData = {
    title: string;
    author: string;
    isbn: string;
    cover_url: string;
    url: string;
    store_type: string;
    estimated_price: string;
};

export type AddItemForm = ReturnType<typeof useForm<AddItemData>>;

const LINK_PATTERN = /^https?:\/\//i;

export function useAddItemForm({
    stores,
    storeFilter,
    matches,
    onSaved,
}: {
    stores: Option[];
    storeFilter: string | null;
    matches?: ShoppingMatches;
    onSaved: () => void;
}) {
    const { t } = useTranslation();
    const initialSearch = matches?.query ?? '';
    const [search, setSearch] = useState(initialSearch);
    const [searchError, setSearchError] = useState<string | null>(null);
    const [searching, setSearching] = useState(false);
    const [picked, setPicked] = useState<string | null>(null);
    const priceInput = useRef<HTMLInputElement>(null);
    const form = useForm<AddItemData>({
        title: '',
        author: '',
        isbn: '',
        cover_url: '',
        url: '',
        store_type:
            storeFilter ??
            stores.find((store) => store.value === 'online')?.value ??
            stores[0]?.value ??
            '',
        estimated_price: '',
    });

    function changeSearch(value: string) {
        setSearch(value);
        setSearchError(null);
    }

    function lookUp() {
        const query = search.trim();

        if (query === '') {
            setSearchError(t('Escreva o ISBN, o título ou cole o link.'));

            return;
        }

        // Pasted link: kept on the item, to open that listing instead of the search.
        if (LINK_PATTERN.test(query)) {
            form.setData('url', query);
        }

        setSearchError(null);
        setPicked(null);
        router.reload({
            only: ['matches'],
            data: { match: query, store: storeFilter ?? undefined },
            onStart: () => setSearching(true),
            onFinish: () => setSearching(false),
        });
    }

    function pick(candidate: Candidate) {
        setPicked(candidate.isbn_13 ?? candidate.title);
        form.clearErrors();
        form.setData((data) => ({
            ...data,
            title: candidate.title,
            author: candidate.authors.join(', '),
            isbn: candidate.isbn_13 ?? '',
            cover_url: candidate.cover_url ?? '',
        }));
        // The price does not come from the metadata sources: it is the next thing to fill in.
        priceInput.current?.focus();
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        if (form.data.title.trim() === '') {
            form.setError('title', t('Informe o título.'));
            focusField('title');

            return;
        }

        form.post(storeShopping.url(), {
            preserveScroll: true,
            onSuccess: onSaved,
        });
    }

    return {
        form,
        search,
        changeSearch,
        searchError,
        searching,
        picked,
        lookUp,
        pick,
        submit,
        priceInput,
        isDirty: form.isDirty || search !== initialSearch,
    };
}

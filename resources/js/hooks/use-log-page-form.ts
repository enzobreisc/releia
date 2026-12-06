import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { store } from '@/routes/quick-log';
import type { ReadingSummary } from '@/types';

export function useLogPageForm(book: ReadingSummary) {
    const form = useForm({
        book_id: book.book_id,
        page_to: String(book.current_page),
    });
    const gained = Math.max(
        0,
        (Number(form.data.page_to) || 0) - book.current_page,
    );

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(store.url());
    }

    return {
        pageInput: form.data.page_to,
        pageError: form.errors.page_to,
        gained,
        canSave: !form.processing && gained > 0,
        setPageInput: (value: string) => form.setData('page_to', value),
        submit,
    };
}

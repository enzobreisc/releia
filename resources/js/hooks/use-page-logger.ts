import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { bumpPage } from '@/lib/session';
import { store } from '@/routes/sessions';
import type { ReadingSummary } from '@/types';

export function usePageLogger(reading: ReadingSummary) {
    const form = useForm({ page_to: String(reading.current_page) });
    const typedPage = Number(form.data.page_to) || 0;

    function save(event: FormEvent) {
        event.preventDefault();
        form.submit(store(reading.book_id), { preserveScroll: true });
    }

    function bump(pages: number) {
        form.setData(
            'page_to',
            String(
                bumpPage(
                    typedPage || reading.current_page,
                    pages,
                    reading.pages,
                ),
            ),
        );
    }

    return {
        form,
        typedPage,
        isUnchanged: typedPage === reading.current_page,
        save,
        bump,
    };
}

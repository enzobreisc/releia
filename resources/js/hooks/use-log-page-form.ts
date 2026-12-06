import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { focusField } from '@/lib/focus-field';
import { pageToProblem } from '@/lib/page-log-problem';
import { store } from '@/routes/quick-log';
import type { ReadingSummary } from '@/types';

export function useLogPageForm(book: ReadingSummary) {
    const { t } = useTranslation();
    const form = useForm({
        book_id: book.book_id,
        page_to: String(book.current_page),
    });
    const gained = Math.max(
        0,
        (Number(form.data.page_to) || 0) - book.current_page,
    );

    function setPageInput(value: string) {
        form.setData('page_to', value);
        form.clearErrors('page_to');
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        const problem = pageToProblem({
            input: form.data.page_to,
            currentPage: book.current_page,
            pages: book.pages,
        });

        if (problem) {
            form.setError(problem.field, t(problem.key, problem.params));
            focusField(problem.field);

            return;
        }

        form.post(store.url());
    }

    return {
        pageInput: form.data.page_to,
        pageError: form.errors.page_to,
        gained,
        isProcessing: form.processing,
        setPageInput,
        submit,
    };
}

import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { focusField } from '@/lib/focus-field';
import { minutesProblem, pageToProblem } from '@/lib/page-log-problem';
import { bumpPage } from '@/lib/session';
import { store } from '@/routes/sessions';
import type { ReadingSummary } from '@/types';

export function usePageLogger(reading: ReadingSummary, onSaved?: () => void) {
    const { t } = useTranslation();
    const form = useForm({
        page_to: String(reading.current_page),
        minutes: '',
    });
    const typedPage = Number(form.data.page_to) || 0;

    function setPageInput(value: string) {
        form.setData('page_to', value);
        form.clearErrors('page_to');
    }

    function setMinutes(value: string) {
        form.setData('minutes', value);
        form.clearErrors('minutes');
    }

    function save(event: FormEvent) {
        event.preventDefault();

        const problem =
            pageToProblem({
                input: form.data.page_to,
                currentPage: reading.current_page,
                pages: reading.pages,
            }) ?? minutesProblem(form.data.minutes);

        if (problem) {
            form.setError(problem.field, t(problem.key, problem.params));
            focusField(problem.field);

            return;
        }

        form.transform((data) => ({
            page_to: data.page_to,
            minutes: data.minutes || null,
        }));
        form.submit(store(reading.book_id), {
            preserveScroll: true,
            onSuccess: onSaved,
        });
    }

    function bump(pages: number) {
        setPageInput(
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
        save,
        bump,
        setPageInput,
        setMinutes,
    };
}

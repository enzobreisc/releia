import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import type { Timer } from '@/components/quick-log/types';
import { useTranslation } from '@/hooks/use-translation';
import { focusField } from '@/lib/focus-field';
import { pageToProblem } from '@/lib/page-log-problem';
import { reviewReason, sessionMinutes } from '@/lib/session';
import { finish } from '@/routes/quick-log/timer';

export function useFinishSessionForm(timer: Timer, onSaved: () => void) {
    const { t } = useTranslation();
    const form = useForm({
        page_to: String(timer.page),
        minutes: String(sessionMinutes(timer.elapsed)),
        pages_read: '',
    });
    const pageTo = Number(form.data.page_to) || 0;
    const gained = Math.max(0, pageTo - timer.start_page);
    const reason = reviewReason(timer.review, timer.elapsed, gained);

    function setPageInput(value: string) {
        form.setData('page_to', value);
        form.clearErrors('page_to');
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        const problem = pageToProblem({
            input: form.data.page_to,
            currentPage: timer.start_page,
        });

        if (problem) {
            form.setError(problem.field, t(problem.key, problem.params));
            focusField(problem.field);

            return;
        }

        form.transform((data) =>
            reason === null
                ? { page_to: data.page_to }
                : {
                      page_to: data.page_to,
                      minutes: data.minutes,
                      pages_read: Math.min(
                          gained,
                          Number(data.pages_read) || gained,
                      ),
                  },
        );
        form.post(finish.url(), { onSuccess: onSaved });
    }

    return {
        gained,
        reason,
        minutes: form.data.minutes,
        pagesRead: form.data.pages_read || String(gained),
        setMinutes: (value: string) => form.setData('minutes', value),
        setPagesRead: (value: string) => form.setData('pages_read', value),
        pageInput: form.data.page_to,
        pageError: form.errors.page_to,
        isProcessing: form.processing,
        setPageInput,
        submit,
    };
}

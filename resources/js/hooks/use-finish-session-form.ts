import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import type { Timer } from '@/components/quick-log/types';
import { finish } from '@/routes/quick-log/timer';

export function useFinishSessionForm(timer: Timer, onSaved: () => void) {
    const form = useForm({ page_to: String(timer.page) });
    const pageTo = Number(form.data.page_to) || 0;
    const gained = Math.max(0, pageTo - timer.start_page);

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(finish.url(), { onSuccess: onSaved });
    }

    return {
        gained,
        pageInput: form.data.page_to,
        pageError: form.errors.page_to,
        isProcessing: form.processing,
        isSaveDisabled: form.processing || gained === 0,
        setPageInput: (value: string) => form.setData('page_to', value),
        submit,
    };
}

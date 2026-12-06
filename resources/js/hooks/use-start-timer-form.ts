import { useForm } from '@inertiajs/react';
import { start } from '@/routes/quick-log/timer';
import type { ReadingSummary } from '@/types';

export function useStartTimerForm(book: ReadingSummary) {
    const form = useForm({
        book_id: book.book_id,
        start_page: book.current_page,
    });

    function startTimer() {
        form.post(start.url());
    }

    return {
        timerError: form.errors.start_page,
        isStarting: form.processing,
        startTimer,
    };
}

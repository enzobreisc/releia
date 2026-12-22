import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { toForm } from '@/components/add-book/book-form';
import { store } from '@/routes/quick-log/add';
import type { Candidate } from '@/types';
import { READ_STATUS } from './constants';

const MANUAL_SOURCE = 'manual';

type ScannedBookValues = ReturnType<typeof initialValues>;

function initialValues(candidate: Candidate | null, isbn: string | null) {
    const details = candidate
        ? toForm(candidate)
        : {
              title: '',
              subtitle: '',
              authors: '',
              isbn_13: isbn ?? '',
              publisher: '',
              published_year: '',
              series: '',
              series_position: '',
              pages: '',
              genre: '',
              description: '',
              cover_url: '',
              source: MANUAL_SOURCE,
          };

    return { ...details, status: 'want_to_read', undated: false };
}

export function useScannedBookForm(
    candidate: Candidate | null,
    isbn: string | null,
) {
    const form = useForm<ScannedBookValues>(initialValues(candidate, isbn));

    function chooseStatus(status: string) {
        form.setData((values) => ({
            ...values,
            status,
            undated: status === READ_STATUS,
        }));
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(store.url());
    }

    return { form, chooseStatus, submit };
}

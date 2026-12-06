import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import type { Reader } from '@/components/profile/types';
import { update as updateProfile } from '@/routes/profile';

export type ReaderFormValues = {
    name: string;
    bio: string;
};

export function useReaderForm(reader: Reader, onSaved: () => void) {
    const form = useForm<ReaderFormValues>({
        name: reader.name ?? '',
        bio: reader.bio ?? '',
    });

    function save(event: FormEvent) {
        event.preventDefault();

        form.submit(updateProfile(), {
            preserveScroll: true,
            onSuccess: onSaved,
        });
    }

    return { form, save };
}

export type ReaderEditor = ReturnType<typeof useReaderForm>;

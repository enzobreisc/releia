import { useForm } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { useDiscardGuard } from '@/hooks/use-discard-guard';
import { update } from '@/routes/books';
import type { BookDetail } from '@/types';
import { countChanges, initialFields } from './fields';
import type { Fields } from './types';

export function useBookEditorForm(book: BookDetail, onClose: () => void) {
    const initial = useRef(initialFields(book)).current;
    const form = useForm<Fields>(initial);
    const changed = countChanges(form.data, initial);
    const guard = useDiscardGuard({ isDirty: changed > 0, onClose });

    function save() {
        form.transform((data) => ({
            ...data,
            cover_file: data.cover_file ?? undefined,
            _method: 'patch',
        }));
        form.post(update(book.id).url, {
            preserveScroll: true,
            forceFormData: form.data.cover_file !== null,
            onSuccess: onClose,
        });
    }

    useEffect(() => {
        function onKeyDown(event: KeyboardEvent) {
            if (event.metaKey && event.key.toLowerCase() === 's') {
                event.preventDefault();
                save();
            }
        }

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    });

    return {
        form,
        changed,
        confirmClose: guard.isConfirming,
        keepEditing: guard.keepEditing,
        requestClose: guard.requestClose,
        save,
    };
}

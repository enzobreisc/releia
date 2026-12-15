import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import type {
    AssistantQualitySettings,
    SettingsGoals,
} from '@/components/settings/types';
import { useSettingsForm } from '@/hooks/use-settings-form';
import { update as updateQuality } from '@/routes/settings/assistant-quality';
import { update as updateGoogleBooksKey } from '@/routes/settings/google-books-key';

type SaveStep = {
    isDirty: boolean;
    submit: (onSaved: () => void) => void;
};

/** One save bar for three endpoints: the dirty forms are submitted one after another. */
export function useSettingsPage({
    goals,
    locale,
    quality,
}: {
    goals: SettingsGoals;
    locale: string;
    quality: AssistantQualitySettings;
}) {
    const goalsEditor = useSettingsForm(goals, locale);
    const qualityForm = useForm({ quality: quality.value });
    const keyForm = useForm({ google_books_key: '' });

    const steps: SaveStep[] = [
        {
            isDirty: goalsEditor.form.isDirty,
            submit: goalsEditor.save,
        },
        {
            isDirty: qualityForm.isDirty,
            submit: (onSaved) =>
                qualityForm.put(updateQuality.url(), {
                    preserveScroll: true,
                    onSuccess: () => {
                        qualityForm.setDefaults(qualityForm.data);
                        onSaved();
                    },
                }),
        },
        {
            isDirty: keyForm.isDirty,
            submit: (onSaved) =>
                keyForm.put(updateGoogleBooksKey.url(), {
                    preserveScroll: true,
                    onSuccess: () => {
                        keyForm.reset();
                        onSaved();
                    },
                }),
        },
    ];
    const pending = steps.filter((step) => step.isDirty);

    function saveFrom(index: number) {
        pending[index]?.submit(() => saveFrom(index + 1));
    }

    function save(event: FormEvent) {
        event.preventDefault();
        saveFrom(0);
    }

    function discard() {
        goalsEditor.form.resetAndClearErrors();
        qualityForm.resetAndClearErrors();
        keyForm.resetAndClearErrors();
    }

    return {
        goalsEditor,
        qualityForm,
        keyForm,
        changeCount: pending.length,
        isSaving:
            goalsEditor.form.processing ||
            qualityForm.processing ||
            keyForm.processing,
        save,
        discard,
    };
}

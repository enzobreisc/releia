import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Field, Select } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { update } from '@/routes/settings/assistant-quality';
import { AssistantAvailabilityNotice } from './assistant-availability-notice';
import type {
    AssistantModelAvailability,
    AssistantQualitySettings,
} from './types';

export function AssistantQualityForm({
    quality,
    availability,
}: {
    quality: AssistantQualitySettings;
    availability?: AssistantModelAvailability;
}) {
    const { t } = useTranslation();
    const form = useForm({ quality: quality.value });
    const selected = quality.options.find(
        (option) => option.value === form.data.quality,
    );

    const save = (event: FormEvent) => {
        event.preventDefault();

        form.put(update.url(), { preserveScroll: true });
    };

    return (
        <form onSubmit={save} className="flex flex-col gap-4">
            <Field label={t('Qualidade')} error={form.errors.quality}>
                <Select
                    name="quality"
                    value={form.data.quality}
                    onChange={(event) => {
                        form.setData('quality', event.target.value);
                        form.clearErrors('quality');
                    }}
                >
                    {quality.options.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </Select>
            </Field>

            {selected && (
                <p className="text-caption text-muted">
                    {selected.description}
                </p>
            )}

            <AssistantAvailabilityNotice
                availability={availability}
                model={quality.model}
                command={quality.pull_command}
            />

            <div className="flex gap-2">
                <Button
                    type="submit"
                    variant="secondary"
                    disabled={form.processing}
                >
                    {t('Salvar')}
                </Button>
            </div>
        </form>
    );
}

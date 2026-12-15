import type { InertiaFormProps } from '@inertiajs/react';
import { Field, Select } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { AssistantAvailabilityNotice } from './assistant-availability-notice';
import type {
    AssistantModelAvailability,
    AssistantQualitySettings,
} from './types';

export function AssistantQualityForm({
    form,
    quality,
    availability,
}: {
    form: InertiaFormProps<{ quality: string }>;
    quality: AssistantQualitySettings;
    availability?: AssistantModelAvailability;
}) {
    const { t } = useTranslation();
    const selected = quality.options.find(
        (option) => option.value === form.data.quality,
    );

    return (
        <div className="flex flex-col gap-4">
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
        </div>
    );
}

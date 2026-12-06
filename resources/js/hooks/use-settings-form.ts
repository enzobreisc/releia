import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import type { SettingsGoals } from '@/components/settings/types';
import { useTranslation } from '@/hooks/use-translation';
import { saveStep } from '@/lib/field-problem';
import { focusField } from '@/lib/focus-field';
import { goalProblem } from '@/lib/goal-problem';
import { update as updateSettings } from '@/routes/settings';

export type SettingsFormValues = {
    yearly_goal: string;
    daily_goal: string;
    locale: string;
};

type SettingsSource = {
    goals: SettingsGoals;
    locale: string;
};

export function useSettingsForm(source: SettingsSource) {
    const { t } = useTranslation();
    const form = useForm<SettingsFormValues>(valuesOf(source));

    function setGoal(field: 'yearly_goal' | 'daily_goal', value: string) {
        form.setData(field, value);
        form.clearErrors(field);
    }

    function save(event: FormEvent) {
        event.preventDefault();

        const step = saveStep(
            goalProblem({
                yearly: form.data.yearly_goal,
                daily: form.data.daily_goal,
                isYearlyRequired: false,
            }),
            !form.isDirty,
        );

        if (step.kind === 'skip') {
            return;
        }

        if (step.kind === 'explain') {
            form.setError(
                step.problem.field,
                t(step.problem.key, step.problem.params),
            );
            focusField(step.problem.field);

            return;
        }

        form.submit(updateSettings(), {
            preserveScroll: true,
            onSuccess: () => form.setDefaults(form.data),
        });
    }

    return { form, save, setGoal };
}

export type SettingsEditor = ReturnType<typeof useSettingsForm>;

function valuesOf({ goals, locale }: SettingsSource): SettingsFormValues {
    return {
        yearly_goal: goalText(goals.yearly),
        daily_goal: goalText(goals.daily),
        locale,
    };
}

function goalText(goal: number | null): string {
    return goal === null ? '' : String(goal);
}

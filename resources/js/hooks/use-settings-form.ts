import { useForm } from '@inertiajs/react';
import type { SettingsGoals } from '@/components/settings/types';
import { useTranslation } from '@/hooks/use-translation';
import { saveStep } from '@/lib/field-problem';
import { focusField } from '@/lib/focus-field';
import { goalProblem } from '@/lib/goal-problem';
import { update as updateSettings } from '@/routes/settings';

export type SettingsFormValues = {
    yearly_goal: string;
    daily_goal: string;
};

export function useSettingsForm(goals: SettingsGoals, locale: string) {
    const { t } = useTranslation();
    const form = useForm<SettingsFormValues>(valuesOf(goals));

    function setGoal(field: 'yearly_goal' | 'daily_goal', value: string) {
        form.setData(field, value);
        form.clearErrors(field);
    }

    function save(onSaved: () => void) {
        const step = saveStep(
            goalProblem({
                yearly: form.data.yearly_goal,
                daily: form.data.daily_goal,
                isYearlyRequired: false,
            }),
            !form.isDirty,
        );

        if (step.kind === 'skip') {
            onSaved();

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

        form.transform((data) => ({ ...data, locale }));
        form.submit(updateSettings(), {
            preserveScroll: true,
            onSuccess: () => {
                form.setDefaults(form.data);
                onSaved();
            },
        });
    }

    return { form, save, setGoal };
}

export type SettingsEditor = ReturnType<typeof useSettingsForm>;

function valuesOf(goals: SettingsGoals): SettingsFormValues {
    return {
        yearly_goal: goalText(goals.yearly),
        daily_goal: goalText(goals.daily),
    };
}

function goalText(goal: number | null): string {
    return goal === null ? '' : String(goal);
}

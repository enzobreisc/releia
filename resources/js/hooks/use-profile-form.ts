import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import type { ProfileGoals, Reader } from '@/components/profile/types';
import { useTranslation } from '@/hooks/use-translation';
import { saveStep } from '@/lib/field-problem';
import { focusField } from '@/lib/focus-field';
import { goalProblem } from '@/lib/goal-problem';
import { update as updateProfile } from '@/routes/profile';

export type ProfileFormValues = {
    name: string;
    bio: string;
    yearly_goal: string;
    daily_goal: string;
    locale: string;
};

type ProfileFormSource = {
    reader: Reader;
    goals: ProfileGoals;
    locale: string;
};

export function useProfileForm(source: ProfileFormSource) {
    const { t } = useTranslation();
    const form = useForm<ProfileFormValues>(valuesOf(source));

    function setGoal(field: 'yearly_goal' | 'daily_goal', value: string) {
        form.setData(field, value);
        form.clearErrors(field);
    }

    function save(event: FormEvent) {
        event.preventDefault();

        const values = trimmedNames(form.data);
        const step = saveStep(
            goalProblem({
                yearly: values.yearly_goal,
                daily: values.daily_goal,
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

        form.transform(() => values);
        form.submit(updateProfile(), {
            preserveScroll: true,
            onSuccess: () => {
                form.setData(values);
                form.setDefaults(values);
            },
        });
    }

    return { form, save, setGoal };
}

export type ProfileEditor = ReturnType<typeof useProfileForm>;

function valuesOf({
    reader,
    goals,
    locale,
}: ProfileFormSource): ProfileFormValues {
    return {
        name: reader.name ?? '',
        bio: reader.bio ?? '',
        yearly_goal: goalText(goals.yearly),
        daily_goal: goalText(goals.daily),
        locale,
    };
}

function goalText(goal: number | null): string {
    return goal === null ? '' : String(goal);
}

/** The server trims names too; the form follows the trimmed values so it does not stay dirty after a save. */
function trimmedNames(values: ProfileFormValues): ProfileFormValues {
    return { ...values, name: values.name.trim(), bio: values.bio.trim() };
}

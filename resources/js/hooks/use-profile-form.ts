import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import type { ProfileGoals, Reader } from '@/components/profile/types';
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
    const form = useForm<ProfileFormValues>(valuesOf(source));

    function save(event: FormEvent) {
        event.preventDefault();

        const values = trimmedNames(form.data);
        form.transform(() => values);
        form.submit(updateProfile(), {
            preserveScroll: true,
            onSuccess: () => {
                form.setData(values);
                form.setDefaults(values);
            },
        });
    }

    return { form, save };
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

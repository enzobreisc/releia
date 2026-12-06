import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useId } from 'react';
import { Dialog, DialogCancelButton } from '@/components/dialog';
import { Button, Field, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { saveStep } from '@/lib/field-problem';
import { focusField } from '@/lib/focus-field';
import { goalProblem } from '@/lib/goal-problem';
import {
    DAILY_GOAL_MAX,
    DAILY_GOAL_MIN,
    YEARLY_GOAL_MAX,
    YEARLY_GOAL_MIN,
} from '@/lib/input-limits';
import { update as updateGoal } from '@/routes/goal';

const DEFAULT_YEARLY_GOAL = 12;

export function GoalForm({
    current,
    currentDaily,
    onClose,
}: {
    current: number | null;
    currentDaily: number | null;
    onClose: () => void;
}) {
    const { t } = useTranslation();
    const formId = useId();
    const form = useForm({
        yearly_goal: String(current ?? DEFAULT_YEARLY_GOAL),
        daily_goal: currentDaily === null ? '' : String(currentDaily),
    });

    function setGoal(field: 'yearly_goal' | 'daily_goal', value: string) {
        form.setData(field, value);
        form.clearErrors(field);
    }

    function save(event: FormEvent) {
        event.preventDefault();

        const storedDaily = currentDaily === null ? '' : String(currentDaily);
        const isUnchanged =
            current !== null &&
            form.data.yearly_goal === String(current) &&
            form.data.daily_goal === storedDaily;
        const step = saveStep(
            goalProblem({
                yearly: form.data.yearly_goal,
                daily: form.data.daily_goal,
                isYearlyRequired: true,
            }),
            isUnchanged,
        );

        if (step.kind === 'skip') {
            onClose();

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

        form.submit(updateGoal(), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    }

    return (
        <Dialog
            title={t('Meta de leitura')}
            onClose={onClose}
            isDirty={form.isDirty}
            footer={
                <>
                    <DialogCancelButton />
                    <Button
                        type="submit"
                        form={formId}
                        disabled={form.processing}
                    >
                        {t('Salvar')}
                    </Button>
                </>
            }
        >
            <form
                id={formId}
                onSubmit={save}
                noValidate
                className="flex items-end gap-3"
            >
                <Field
                    label={t('Meta de livros')}
                    error={form.errors.yearly_goal}
                >
                    <Input
                        name="yearly_goal"
                        type="number"
                        min={YEARLY_GOAL_MIN}
                        max={YEARLY_GOAL_MAX}
                        value={form.data.yearly_goal}
                        onChange={(event) =>
                            setGoal('yearly_goal', event.target.value)
                        }
                    />
                </Field>
                <Field
                    label={t('Meta diária (páginas)')}
                    error={form.errors.daily_goal}
                >
                    <Input
                        name="daily_goal"
                        type="number"
                        min={DAILY_GOAL_MIN}
                        max={DAILY_GOAL_MAX}
                        value={form.data.daily_goal}
                        onChange={(event) =>
                            setGoal('daily_goal', event.target.value)
                        }
                    />
                </Field>
            </form>
        </Dialog>
    );
}

import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useId } from 'react';
import { Dialog } from '@/components/dialog';
import { Button, Field, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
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

    function save(event: FormEvent) {
        event.preventDefault();
        form.submit(updateGoal(), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    }

    return (
        <Dialog
            title={t('Meta de leitura')}
            onClose={onClose}
            footer={
                <>
                    <Button variant="secondary" onClick={onClose}>
                        {t('Cancelar')}
                    </Button>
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
            <form id={formId} onSubmit={save} className="flex items-end gap-3">
                <Field
                    label={t('Meta de livros')}
                    error={form.errors.yearly_goal}
                >
                    <Input
                        type="number"
                        min={YEARLY_GOAL_MIN}
                        max={YEARLY_GOAL_MAX}
                        value={form.data.yearly_goal}
                        onChange={(event) =>
                            form.setData('yearly_goal', event.target.value)
                        }
                    />
                </Field>
                <Field
                    label={t('Meta diária (páginas)')}
                    error={form.errors.daily_goal}
                >
                    <Input
                        type="number"
                        min={DAILY_GOAL_MIN}
                        max={DAILY_GOAL_MAX}
                        value={form.data.daily_goal}
                        onChange={(event) =>
                            form.setData('daily_goal', event.target.value)
                        }
                    />
                </Field>
            </form>
        </Dialog>
    );
}

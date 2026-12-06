import { Field, Input } from '@/components/form';
import { SectionGroup } from '@/components/section-group';
import type { SettingsEditor } from '@/hooks/use-settings-form';
import { useTranslation } from '@/hooks/use-translation';
import {
    DAILY_GOAL_MAX,
    DAILY_GOAL_MIN,
    YEARLY_GOAL_MAX,
    YEARLY_GOAL_MIN,
} from '@/lib/input-limits';

export function GoalFields({ editor }: { editor: SettingsEditor }) {
    const { form, setGoal } = editor;
    const { t } = useTranslation();

    return (
        <SectionGroup label={t('Metas')}>
            <div className="grid grid-cols-2 gap-3">
                <Field
                    label={t('Livros por ano')}
                    error={form.errors.yearly_goal}
                >
                    <Input
                        name="yearly_goal"
                        type="number"
                        inputMode="numeric"
                        min={YEARLY_GOAL_MIN}
                        max={YEARLY_GOAL_MAX}
                        value={form.data.yearly_goal}
                        onChange={(event) =>
                            setGoal('yearly_goal', event.target.value)
                        }
                    />
                </Field>
                <Field
                    label={t('Páginas por dia')}
                    error={form.errors.daily_goal}
                >
                    <Input
                        name="daily_goal"
                        type="number"
                        inputMode="numeric"
                        min={DAILY_GOAL_MIN}
                        max={DAILY_GOAL_MAX}
                        value={form.data.daily_goal}
                        onChange={(event) =>
                            setGoal('daily_goal', event.target.value)
                        }
                    />
                </Field>
            </div>
        </SectionGroup>
    );
}

import { Field, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { ProfileEditor } from '@/hooks/use-profile-form';
import {
    DAILY_GOAL_MAX,
    DAILY_GOAL_MIN,
    YEARLY_GOAL_MAX,
    YEARLY_GOAL_MIN,
} from '@/lib/input-limits';
import { SettingsGroup } from './settings-group';

export function GoalFields({ form }: { form: ProfileEditor['form'] }) {
    const { t } = useTranslation();

    return (
        <SettingsGroup label={t('Metas')}>
            <div className="grid grid-cols-2 gap-3">
                <Field
                    label={t('Livros por ano')}
                    error={form.errors.yearly_goal}
                >
                    <Input
                        type="number"
                        inputMode="numeric"
                        min={YEARLY_GOAL_MIN}
                        max={YEARLY_GOAL_MAX}
                        value={form.data.yearly_goal}
                        onChange={(event) =>
                            form.setData('yearly_goal', event.target.value)
                        }
                    />
                </Field>
                <Field
                    label={t('Páginas por dia')}
                    error={form.errors.daily_goal}
                >
                    <Input
                        type="number"
                        inputMode="numeric"
                        min={DAILY_GOAL_MIN}
                        max={DAILY_GOAL_MAX}
                        value={form.data.daily_goal}
                        onChange={(event) =>
                            form.setData('daily_goal', event.target.value)
                        }
                    />
                </Field>
            </div>
        </SettingsGroup>
    );
}

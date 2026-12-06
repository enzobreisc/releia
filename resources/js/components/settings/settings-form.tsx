import { Button } from '@/components/form';
import { useSettingsForm } from '@/hooks/use-settings-form';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';
import { GoalFields } from './goal-fields';
import { LocaleField } from './locale-field';
import type { SettingsGoals } from './types';

export function SettingsForm({
    goals,
    locale,
    locales,
}: {
    goals: SettingsGoals;
    locale: string;
    locales: Option[];
}) {
    const { t } = useTranslation();
    const editor = useSettingsForm({ goals, locale });
    const { form, save } = editor;

    return (
        <form onSubmit={save} noValidate className="flex flex-col gap-8">
            <GoalFields editor={editor} />
            <LocaleField form={form} locales={locales} />

            <div className="flex flex-wrap gap-3 border-t border-border pt-6">
                <Button type="submit" size="lg" disabled={form.processing}>
                    {t('Salvar')}
                </Button>
                <Button
                    variant="secondary"
                    size="lg"
                    disabled={!form.isDirty}
                    onClick={() => form.resetAndClearErrors()}
                >
                    {t('Cancelar')}
                </Button>
            </div>
        </form>
    );
}

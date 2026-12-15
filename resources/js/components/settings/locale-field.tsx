import { router } from '@inertiajs/react';
import { Segmented } from '@/components/form';
import { SectionGroup } from '@/components/section-group';
import { useTranslation } from '@/hooks/use-translation';
import { update as updateSettings } from '@/routes/settings';
import type { Option } from '@/types';
import type { SettingsGoals } from './types';

export function LocaleField({
    locale,
    locales,
    goals,
}: {
    locale: string;
    locales: Option[];
    goals: SettingsGoals;
}) {
    const { t } = useTranslation();

    function change(next: string) {
        router.put(
            updateSettings.url(),
            {
                locale: next,
                yearly_goal: goals.yearly,
                daily_goal: goals.daily,
            },
            { preserveScroll: true },
        );
    }

    return (
        <SectionGroup label={t('Idioma')}>
            <Segmented
                label={t('Idioma')}
                className="self-start"
                options={locales}
                value={locale}
                onChange={change}
            />
        </SectionGroup>
    );
}

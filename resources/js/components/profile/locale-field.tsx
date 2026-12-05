import { Segmented } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { ProfileEditor } from '@/hooks/use-profile-form';
import type { Option } from '@/types';
import { SettingsGroup } from './settings-group';

export function LocaleField({
    form,
    locales,
}: {
    form: ProfileEditor['form'];
    locales: Option[];
}) {
    const { t } = useTranslation();

    return (
        <SettingsGroup label={t('Idioma')}>
            <Segmented
                label={t('Idioma')}
                className="self-start"
                options={locales}
                value={form.data.locale}
                onChange={(value) => form.setData('locale', value)}
            />
            {form.errors.locale && (
                <span className="text-caption font-semibold text-danger">
                    {form.errors.locale}
                </span>
            )}
        </SettingsGroup>
    );
}

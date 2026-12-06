import { Segmented } from '@/components/form';
import { SectionGroup } from '@/components/section-group';
import type { SettingsEditor } from '@/hooks/use-settings-form';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';

export function LocaleField({
    form,
    locales,
}: {
    form: SettingsEditor['form'];
    locales: Option[];
}) {
    const { t } = useTranslation();

    return (
        <SectionGroup label={t('Idioma')}>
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
        </SectionGroup>
    );
}

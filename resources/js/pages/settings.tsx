import { PageHeader } from '@/components/page-header';
import { PageTrail } from '@/components/page-trail';
import { AssistantQualityForm } from '@/components/settings/assistant-quality-form';
import { GoogleBooksKeyForm } from '@/components/settings/google-books-key-form';
import { SettingsForm } from '@/components/settings/settings-form';
import type {
    AssistantModelAvailability,
    AssistantQualitySettings,
    GoogleBooksKeyStatus,
    SettingsGoals,
} from '@/components/settings/types';
import { SectionGroup } from '@/components/section-group';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';
import { show as profileShow } from '@/routes/profile';

type SettingsProps = {
    locales: Option[];
    goals: SettingsGoals;
    google_books_key: GoogleBooksKeyStatus;
    assistant_quality: AssistantQualitySettings;
    assistant_model_availability?: AssistantModelAvailability;
};

export default function Settings({
    locales,
    goals,
    google_books_key,
    assistant_quality,
    assistant_model_availability,
}: SettingsProps) {
    const { t, locale } = useTranslation();

    return (
        <div className="flex flex-col gap-10">
            <div className="flex flex-col gap-3">
                <PageTrail
                    parentLabel={t('Perfil')}
                    parentHref={profileShow.url()}
                    current={t('Ajustes')}
                />
                <PageHeader title={t('Ajustes')} />
            </div>

            <SettingsForm goals={goals} locale={locale} locales={locales} />

            <SectionGroup label={t('Qualidade do Assistente')}>
                <AssistantQualityForm
                    quality={assistant_quality}
                    availability={assistant_model_availability}
                />
            </SectionGroup>

            <SectionGroup label={t('Google Books')}>
                <GoogleBooksKeyForm status={google_books_key} />
            </SectionGroup>
        </div>
    );
}

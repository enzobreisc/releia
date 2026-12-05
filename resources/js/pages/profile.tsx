import { PageHeader } from '@/components/page-header';
import { ActivitySection } from '@/components/profile/activity-section';
import { ProfileSettings } from '@/components/profile/profile-settings';
import { ReaderMonogram } from '@/components/profile/reader-monogram';
import type {
    ActivityItem,
    GoogleBooksKeyStatus,
    PinnedBook,
    PinOption,
    ProfileGoals,
    Reader,
} from '@/components/profile/types';
import { useProfileForm } from '@/hooks/use-profile-form';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';

type ProfileProps = {
    reader: Reader;
    locales: Option[];
    google_books_key: GoogleBooksKeyStatus;
    since: string;
    goals: ProfileGoals;
    pinned: PinnedBook[];
    pin_options: PinOption[];
    pin_limit: number;
    activity: ActivityItem[];
};

export default function Profile({
    reader,
    locales,
    google_books_key,
    since,
    goals,
    pinned,
    pin_options,
    pin_limit,
    activity,
}: ProfileProps) {
    const { t, locale, monthYear } = useTranslation();
    const editor = useProfileForm({ reader, goals, locale });

    return (
        <div className="flex flex-col gap-8">
            <div className="flex items-center gap-5">
                <ReaderMonogram name={reader.name} />
                <PageHeader
                    title={reader.name ?? t('Seu perfil')}
                    headTitle={t('Perfil')}
                    label={t('Seu histórico')}
                    description={t('Lendo desde :date', {
                        date: monthYear(`${since}-01`),
                    })}
                />
            </div>

            <div className="flex flex-col gap-10 lg:flex-row lg:items-start lg:gap-12">
                <div className="w-full lg:w-150 lg:shrink-0">
                    <ProfileSettings
                        editor={editor}
                        locales={locales}
                        googleBooksKey={google_books_key}
                        pinned={pinned}
                        pinOptions={pin_options}
                        pinLimit={pin_limit}
                    />
                </div>
                <div className="min-w-0 flex-1">
                    <ActivitySection activity={activity} />
                </div>
            </div>
        </div>
    );
}

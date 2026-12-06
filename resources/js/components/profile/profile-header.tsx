import { Link } from '@inertiajs/react';
import { Button, buttonClass } from '@/components/form';
import { PageHeader } from '@/components/page-header';
import { ReaderMonogram } from '@/components/profile/reader-monogram';
import type { Reader } from '@/components/profile/types';
import { useTranslation } from '@/hooks/use-translation';
import { show as settingsShow } from '@/routes/settings';

export function ProfileHeader({
    reader,
    since,
    onEdit,
}: {
    reader: Reader;
    since: string;
    onEdit: () => void;
}) {
    const { t, monthYear } = useTranslation();

    return (
        <header className="flex flex-col gap-4">
            <div className="flex flex-wrap items-center gap-5">
                <ReaderMonogram name={reader.name} />
                <div className="min-w-0 flex-1">
                    <PageHeader
                        title={reader.name ?? t('Seu perfil')}
                        headTitle={t('Perfil')}
                        label={t('Seu histórico')}
                        description={t('Lendo desde :date', {
                            date: monthYear(`${since}-01`),
                        })}
                        actions={
                            <div className="flex gap-2">
                                <Button variant="secondary" onClick={onEdit}>
                                    {t('Editar perfil')}
                                </Button>
                                <Link
                                    href={settingsShow.url()}
                                    className={buttonClass({
                                        variant: 'secondary',
                                    })}
                                >
                                    {t('Ajustes')}
                                </Link>
                            </div>
                        }
                    />
                </div>
            </div>
            {reader.bio && (
                <p className="max-w-prose text-body font-medium text-secondary">
                    {reader.bio}
                </p>
            )}
        </header>
    );
}

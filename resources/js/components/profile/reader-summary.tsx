import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { Reader } from './types';

export function ReaderSummary({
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
        <>
            <div className="flex flex-col gap-1.5">
                <h1 className="font-display text-display font-extrabold max-md:text-display">
                    {reader.name ?? t('Seu perfil')}
                </h1>
                <span className="text-caption text-muted">
                    {t('Lendo desde :date', {
                        date: monthYear(`${since}-01`),
                    })}
                </span>
            </div>
            {reader.bio && (
                <p className="text-body font-medium text-secondary">
                    {reader.bio}
                </p>
            )}
            <Button variant="secondary" onClick={onEdit}>
                {t('Editar perfil')}
            </Button>
        </>
    );
}

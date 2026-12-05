import { StatusBadge } from '@/components/status';
import { useTranslation } from '@/hooks/use-translation';
import type { TimelineReading } from '@/types';

export function ReadingMarks({ reading }: { reading: TimelineReading }) {
    const { t } = useTranslation();

    return (
        <>
            {reading.status === 'reading' && (
                <StatusBadge status="reading" label={t('Lendo')} />
            )}
            {reading.status === 'abandoned' && (
                <StatusBadge status="abandoned" label={t('Abandonado')} />
            )}
            {reading.is_reread && (
                <span className="text-label font-bold text-link">
                    ↻ {t('releitura')}
                </span>
            )}
        </>
    );
}

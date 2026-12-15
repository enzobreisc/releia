import { useTranslation } from '@/hooks/use-translation';
import type { ReadingHistory } from '@/types';
import { PanelStat, PeriodStat } from './panel/panel-stat';

export function ReadStats({
    reading,
    pages,
    onEditDates,
}: {
    reading: ReadingHistory;
    pages: number | null;
    onEditDates: () => void;
}) {
    const { t, plural, number } = useTranslation();
    const paceLabel = reading.pages_per_day
        ? t(':pages págs/dia', { pages: Math.round(reading.pages_per_day) })
        : '—';
    const details = [
        plural(reading.sessions_count, 'sessão', 'sessões'),
        pages && t(':pages págs', { pages: number(pages) }),
    ].filter(Boolean);

    return (
        <section className="flex flex-col gap-3 border-t border-border pt-5">
            <dl className="flex flex-wrap gap-x-10 gap-y-4">
                <PanelStat label={t('Tempo')}>
                    {reading.days ? plural(reading.days, 'dia', 'dias') : '—'}
                </PanelStat>
                <PeriodStat reading={reading} onEditDates={onEditDates} />
                <PanelStat label={t('Ritmo')}>{paceLabel}</PanelStat>
            </dl>
            <p className="text-caption font-medium text-muted">
                {details.join(' · ')}
            </p>
        </section>
    );
}

import { HeatMap } from '@/components/heat-map';
import { useTranslation } from '@/hooks/use-translation';
import type { CalendarDay } from '@/types';
import type { YearSummary } from './types';

export function ReadingCalendar({
    days,
    year,
    summary,
}: {
    days: CalendarDay[];
    year: number;
    summary: YearSummary;
}) {
    const { t, plural } = useTranslation();

    if (summary.reading_days === 0) {
        return (
            <p className="text-body text-muted">
                {t('Nenhuma leitura registrada em :year.', { year })}
            </p>
        );
    }

    return (
        <div className="flex flex-col gap-3.5">
            <span className="text-caption font-semibold text-muted">
                {t(':days de leitura em :year', {
                    days: plural(summary.reading_days, 'dia', 'dias'),
                    year,
                })}{' '}
                · {t('maior sequência:')}{' '}
                <span className="text-text">
                    {plural(summary.longest_streak, 'dia', 'dias')}
                </span>
            </span>
            <HeatMap days={days} showLegend />
        </div>
    );
}

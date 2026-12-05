import { HeatMap } from '@/components/heat-map';
import { useTranslation } from '@/hooks/use-translation';
import type { CalendarDay } from '@/types';

export type CalendarSummary = {
    reading_days: number;
    pages: number;
};

export function YearCalendar({
    year,
    days,
    summary,
}: {
    year: number;
    days: CalendarDay[];
    summary: CalendarSummary;
}) {
    const { t, plural, number } = useTranslation();

    return (
        <div className="flex flex-col gap-5">
            <div className="flex flex-wrap items-baseline justify-between gap-3">
                <h2 className="font-display text-title font-semibold">
                    {t('Dias lidos em :year', { year })}
                </h2>
                <span className="font-mono text-caption text-muted">
                    {plural(summary.reading_days, 'dia', 'dias')} ·{' '}
                    {t(':pages pág.', { pages: number(summary.pages) })}
                </span>
            </div>
            <HeatMap days={days} showLegend />
        </div>
    );
}

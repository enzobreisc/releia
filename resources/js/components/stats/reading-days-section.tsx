import { HeatMap } from '@/components/heat-map';
import { StatsSection } from '@/components/stats/stats-section';
import { useReadingDaysSentence } from '@/hooks/use-reading-days-sentence';
import { useTranslation } from '@/hooks/use-translation';
import type { StatsPeriod } from '@/lib/stats';
import type { CalendarDay, Indicators, Streak } from '@/types';

export function ReadingDaysSection({
    indicators,
    streak,
    calendar,
    period,
}: {
    indicators: Indicators;
    streak: Streak;
    calendar: CalendarDay[];
    period: StatsPeriod;
}) {
    const { t, number } = useTranslation();
    const sentence = useReadingDaysSentence(indicators, streak, period);

    return (
        <StatsSection
            label={t('Dias de leitura')}
            value={number(indicators.reading_days)}
            footer={<HeatMap days={calendar} showLegend />}
        >
            <p>{sentence}</p>
        </StatsSection>
    );
}

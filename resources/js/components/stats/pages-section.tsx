import { BarChart } from '@/components/stats/bar-chart';
import { StatsSection } from '@/components/stats/stats-section';
import { usePagesSummary } from '@/hooks/use-pages-summary';
import { useTranslation } from '@/hooks/use-translation';
import type { StatsPeriod } from '@/lib/stats';
import type { Indicators, MonthlyBar } from '@/types';

export function PagesSection({
    indicators,
    monthly,
    period,
}: {
    indicators: Indicators;
    monthly: MonthlyBar[];
    period: StatsPeriod;
}) {
    const { t, number } = useTranslation();
    const { averageLine, busiestLine } = usePagesSummary(
        indicators,
        monthly,
        period,
    );

    return (
        <StatsSection
            label={t('Páginas')}
            value={number(indicators.pages_read)}
            chart={
                <BarChart
                    bars={monthly.map((bar) => ({
                        label: bar.label,
                        name: bar.name,
                        value: bar.pages,
                    }))}
                    ariaLabel={t('Páginas')}
                />
            }
        >
            <p>{averageLine}</p>
            {busiestLine && <p>{busiestLine}</p>}
        </StatsSection>
    );
}

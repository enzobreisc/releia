import { useTranslation } from '@/hooks/use-translation';
import type { StatsPeriod } from '@/lib/stats';
import { EMPTY_VALUE } from '@/lib/format';
import { capitalize } from '@/lib/utils';
import type { Indicators, MonthlyBar } from '@/types';

const AVERAGE_FRACTION_DIGITS = 1;

function busiestBucket(bars: MonthlyBar[]): MonthlyBar | null {
    const busiest = bars.reduce<MonthlyBar | null>(
        (top, bar) => (top === null || bar.pages > top.pages ? bar : top),
        null,
    );

    return busiest === null || busiest.pages === 0 ? null : busiest;
}

export function usePagesSummary(
    indicators: Indicators,
    monthly: MonthlyBar[],
    period: StatsPeriod,
) {
    const { t, number } = useTranslation();
    const formatAverage = (value: number | null) =>
        value === null ? EMPTY_VALUE : number(value, AVERAGE_FRACTION_DIGITS);

    const busiest = busiestBucket(monthly);

    return {
        averageLine: t(
            'Média de :perDay páginas por dia, e :perReadingDay nos dias em que você leu.',
            {
                perDay: formatAverage(indicators.pages_per_day),
                perReadingDay: formatAverage(indicators.pages_per_reading_day),
            },
        ),
        busiestLine:
            busiest === null
                ? null
                : t(
                      period.isHistory
                          ? ':name foi o ano de mais leitura.'
                          : ':name foi o mês de mais leitura.',
                      { name: capitalize(busiest.name) },
                  ),
    };
}

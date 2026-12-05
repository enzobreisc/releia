import { useTranslation } from '@/hooks/use-translation';
import type { StatsPeriod } from '@/lib/stats';
import type { Indicators, Streak } from '@/types';

export function useReadingDaysSentence(
    indicators: Indicators,
    streak: Streak,
    period: StatsPeriod,
): string {
    const { t, plural, shortDate } = useTranslation();
    const readingDays = indicators.reading_days;

    const readingLine = period.isHistory
        ? t(
              readingDays === 1
                  ? 'dia com leitura no histórico.'
                  : 'dias com leitura no histórico.',
          )
        : t(
              readingDays === 1
                  ? 'dia com leitura em :year.'
                  : 'dias com leitura em :year.',
              { year: period.selected },
          );

    const longestDays = plural(streak.longest, 'dia', 'dias');
    const longestLine =
        streak.longest_from !== null && streak.longest_to !== null
            ? t('Sua maior sequência foi de :days, de :from a :to.', {
                  days: longestDays,
                  from: shortDate(streak.longest_from),
                  to: shortDate(streak.longest_to),
              })
            : t('Sua maior sequência foi de :days.', { days: longestDays });

    const currentLine = period.isCurrentYear
        ? t('Hoje você está em :days.', {
              days: plural(streak.current, 'dia', 'dias'),
          })
        : '';

    return [readingLine, longestLine, currentLine].filter(Boolean).join(' ');
}

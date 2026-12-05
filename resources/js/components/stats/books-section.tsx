import { BarChart } from '@/components/stats/bar-chart';
import { BookSquares } from '@/components/stats/book-squares';
import { HighlightBook } from '@/components/stats/highlight-book';
import { StatsSection } from '@/components/stats/stats-section';
import { useBooksSentence } from '@/hooks/use-books-sentence';
import { useTranslation } from '@/hooks/use-translation';
import type { StatsPeriod } from '@/lib/stats';
import type { Forecast, Indicators, MonthlyBar, ReadingRef } from '@/types';

export function BooksSection({
    indicators,
    forecast,
    monthly,
    extremes,
    period,
}: {
    indicators: Indicators;
    forecast: Forecast | null;
    monthly: MonthlyBar[];
    extremes: { fastest: ReadingRef | null; longest: ReadingRef | null };
    period: StatsPeriod;
}) {
    const { t, plural, number } = useTranslation();
    const sentence = useBooksSentence(indicators, forecast, period);
    const hasHighlight = extremes.fastest !== null || extremes.longest !== null;

    return (
        <StatsSection
            label={t('Livros')}
            value={number(indicators.books_read)}
            chart={
                forecast === null ? (
                    <BarChart
                        bars={monthly.map((bar) => ({
                            label: bar.label,
                            name: bar.name,
                            value: bar.books,
                        }))}
                        ariaLabel={t('livros por mês')}
                    />
                ) : (
                    <BookSquares forecast={forecast} />
                )
            }
            footer={
                hasHighlight && (
                    <div className="grid gap-3.5 sm:grid-cols-2">
                        <HighlightBook
                            label={t('mais rápido')}
                            reading={extremes.fastest}
                        />
                        <HighlightBook
                            label={t('mais longo')}
                            reading={extremes.longest}
                        />
                    </div>
                )
            }
        >
            <p>{sentence}</p>
            {indicators.rereads > 0 && (
                <p className="text-caption text-muted">
                    {t('Inclui :rereads.', {
                        rereads: plural(
                            indicators.rereads,
                            'releitura',
                            'releituras',
                        ),
                    })}
                </p>
            )}
        </StatsSection>
    );
}

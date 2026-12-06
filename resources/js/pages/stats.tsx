import { PageHeader } from '@/components/page-header';
import { BooksSection } from '@/components/stats/books-section';
import { GenresSection } from '@/components/stats/genres-section';
import { PagesSection } from '@/components/stats/pages-section';
import { PeriodSelector } from '@/components/stats/period-selector';
import { ReadingDaysSection } from '@/components/stats/reading-days-section';
import { useTranslation } from '@/hooks/use-translation';
import { describePeriod } from '@/lib/stats';
import type {
    AuthorsSummary,
    CalendarDay,
    Forecast,
    Indicators,
    MonthlyBar,
    NamedCount,
    ReadingRef,
    Streak,
} from '@/types';

type StatsProps = {
    selected: string;
    years: number[];
    indicators: Indicators;
    monthly: MonthlyBar[];
    genres: NamedCount[];
    authors: AuthorsSummary;
    extremes: {
        fastest: ReadingRef | null;
        longest: ReadingRef | null;
    };
    streak: Streak;
    calendar: CalendarDay[];
    forecast: Forecast | null;
};

export default function Stats({
    selected,
    years,
    indicators,
    monthly,
    genres,
    authors,
    extremes,
    streak,
    calendar,
    forecast,
}: StatsProps) {
    const { t, plural } = useTranslation();
    const period = describePeriod(selected, forecast);

    return (
        <>
            <PageHeader
                label={t('Seu histórico')}
                title={t('Estatísticas')}
                description={plural(
                    indicators.books_read,
                    'livro lido',
                    'livros lidos',
                )}
                actions={<PeriodSelector years={years} selected={selected} />}
            />

            <BooksSection
                indicators={indicators}
                forecast={forecast}
                monthly={monthly}
                extremes={extremes}
                period={period}
            />
            <PagesSection
                indicators={indicators}
                monthly={monthly}
                period={period}
            />
            <GenresSection
                indicators={indicators}
                genres={genres}
                authors={authors}
            />
            <ReadingDaysSection
                indicators={indicators}
                streak={streak}
                calendar={calendar}
                period={period}
            />
        </>
    );
}

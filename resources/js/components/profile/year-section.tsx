import { ReadingCalendar } from '@/components/profile/reading-calendar';
import { YearSelector } from '@/components/profile/year-selector';
import { YearShelf } from '@/components/profile/year-shelf';
import { SectionGroup } from '@/components/section-group';
import { useTranslation } from '@/hooks/use-translation';
import type { CalendarDay, SpineBook } from '@/types';
import type { YearSummary } from './types';

export function YearSection({
    years,
    year,
    books,
    goal,
    calendar,
    summary,
}: {
    years: number[];
    year: number;
    books: SpineBook[];
    goal: number | null;
    calendar: CalendarDay[];
    summary: YearSummary;
}) {
    const { t } = useTranslation();

    return (
        <SectionGroup
            label={t('Meu ano')}
            action={<YearSelector years={years} year={year} />}
        >
            <YearShelf books={books} year={year} goal={goal} />
            <ReadingCalendar days={calendar} year={year} summary={summary} />
        </SectionGroup>
    );
}

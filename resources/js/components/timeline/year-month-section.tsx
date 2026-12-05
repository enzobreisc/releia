import { useTranslation } from '@/hooks/use-translation';
import { monthPagesTotal } from '@/lib/timeline';
import { capitalize } from '@/lib/utils';
import type { TimelineReading } from '@/types';
import { YearReadingRow } from '@/components/timeline/year-reading-row';
import type { YearMonth } from '@/lib/timeline';

export function YearMonthSection({
    yearMonth,
    readings,
    today,
    onOpenMonth,
}: {
    yearMonth: YearMonth;
    readings: TimelineReading[];
    today: string;
    onOpenMonth: (yearMonth: YearMonth) => void;
}) {
    const { t, longMonthName, number, plural } = useTranslation();
    const pages = monthPagesTotal(readings, yearMonth);

    return (
        <section className="flex flex-col gap-2">
            <header className="flex flex-wrap items-baseline gap-x-4 gap-y-1">
                <button
                    type="button"
                    onClick={() => onOpenMonth(yearMonth)}
                    className="font-display text-title font-extrabold hover:text-link"
                >
                    {capitalize(longMonthName(yearMonth.month))}
                </button>
                <span className="font-mono text-caption text-muted">
                    {plural(readings.length, 'livro', 'livros')}
                    {pages !== null &&
                        ` · ${t(':pages págs', { pages: number(pages) })}`}
                </span>
            </header>
            <div className="flex flex-col">
                {readings.map((reading) => (
                    <YearReadingRow
                        key={reading.id}
                        reading={reading}
                        today={today}
                    />
                ))}
            </div>
        </section>
    );
}

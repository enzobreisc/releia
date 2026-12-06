import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { ReadingMarks } from '@/components/timeline/reading-marks';
import { ReadingPeriod } from '@/components/timeline/reading-period';
import { useTranslation } from '@/hooks/use-translation';
import { readingDays } from '@/lib/timeline';
import { show } from '@/routes/books';
import type { TimelineReading } from '@/types';

export function YearReadingRow({
    reading,
    today,
}: {
    reading: TimelineReading;
    today: string;
}) {
    const { t, plural } = useTranslation();

    return (
        <Link
            href={show.url(reading.book_id)}
            className="grid grid-cols-[2.25rem_minmax(0,1fr)] items-center gap-x-4 gap-y-2 border-b border-border py-3 last:border-b-0 hover:bg-active md:grid-cols-[2.25rem_minmax(0,1fr)_11rem_5rem_5rem] md:gap-x-5"
        >
            <BookCover
                src={reading.cover_url}
                title={reading.title}
                author={reading.authors}
                className="w-9"
            />
            <span className="flex min-w-0 flex-col gap-0.5">
                <span className="flex min-w-0 flex-wrap items-center gap-x-2.5 gap-y-1">
                    <span className="truncate text-body font-extrabold">
                        {reading.title}
                    </span>
                    <ReadingMarks reading={reading} />
                </span>
                <span className="truncate text-caption font-semibold text-secondary">
                    {reading.authors}
                </span>
            </span>
            <span className="col-start-2 md:col-start-auto">
                <ReadingPeriod reading={reading} />
            </span>
            <span className="col-start-2 flex items-center gap-4 md:contents">
                <span className="text-caption whitespace-nowrap text-muted">
                    {plural(readingDays(reading, today), 'dia', 'dias')}
                </span>
                <span className="text-caption font-bold whitespace-nowrap text-muted md:text-right">
                    {reading.rating === null
                        ? null
                        : t('nota :rating', { rating: reading.rating })}
                </span>
            </span>
        </Link>
    );
}

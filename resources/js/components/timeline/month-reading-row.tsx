import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { useTranslation } from '@/hooks/use-translation';
import type { MonthRow } from '@/lib/timeline';
import { show } from '@/routes/books';

export const MONTH_CHART_COLUMNS =
    'md:grid-cols-[14rem_minmax(0,1fr)] md:gap-x-5';

export function MonthReadingRow({
    row,
    dayCount,
    peak,
    monthName,
}: {
    row: MonthRow;
    dayCount: number;
    peak: number;
    monthName: string;
}) {
    const { t, number } = useTranslation();
    const { reading } = row;

    return (
        <Link
            href={show.url(reading.book_id)}
            className={`grid gap-x-5 gap-y-3 border-b border-border py-4 last:border-b-0 hover:bg-active ${MONTH_CHART_COLUMNS}`}
        >
            <span className="flex min-w-0 items-start gap-3">
                <BookCover
                    src={reading.cover_url}
                    title={reading.title}
                    author={reading.authors}
                    className="w-10 shrink-0"
                />
                <span className="flex min-w-0 flex-col gap-0.5">
                    <span className="text-body font-extrabold">
                        {reading.title}
                    </span>
                    <span className="truncate text-caption font-semibold text-secondary">
                        {reading.authors}
                    </span>
                    <span className="text-caption text-muted">
                        {t(':pages págs em :month', {
                            pages: number(row.pages),
                            month: monthName,
                        })}
                    </span>
                </span>
            </span>
            <div
                className="grid h-16 items-end gap-px"
                style={{
                    gridTemplateColumns: `repeat(${dayCount}, minmax(0, 1fr))`,
                }}
            >
                {row.days.map((pages, index) => (
                    <span key={index} className="flex h-full items-end">
                        <span
                            className="w-full rounded-t-xs bg-heat-2"
                            style={{
                                height: `${peak === 0 ? 0 : (pages / peak) * 100}%`,
                            }}
                        />
                    </span>
                ))}
            </div>
        </Link>
    );
}

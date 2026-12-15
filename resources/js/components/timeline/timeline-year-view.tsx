import { Segmented } from '@/components/form';
import { IdleMonths } from '@/components/timeline/idle-months';
import { YearMonthSection } from '@/components/timeline/year-month-section';
import { yearBlocks, type YearMonth } from '@/lib/timeline';
import type { TimelineYear } from '@/types';

export function TimelineYearView({
    years,
    year,
    today,
    onYearChange,
    onOpenMonth,
}: {
    years: TimelineYear[];
    year: number;
    today: string;
    onYearChange: (year: number) => void;
    onOpenMonth: (yearMonth: YearMonth) => void;
}) {
    const blocks = yearBlocks(years, year, today);

    return (
        <div className="flex max-w-4xl flex-col gap-8">
            <Segmented
                className="self-start"
                value={String(year)}
                onChange={(next) => onYearChange(Number(next))}
                options={years.map((group) => ({
                    value: String(group.year),
                    label: String(group.year),
                }))}
            />
            <div className="flex flex-col gap-8">
                {blocks.map((block) =>
                    block.kind === 'month' ? (
                        <YearMonthSection
                            key={block.month}
                            yearMonth={{ year, month: block.month }}
                            readings={block.readings}
                            today={today}
                            onOpenMonth={onOpenMonth}
                        />
                    ) : (
                        <IdleMonths
                            key={block.months[0]}
                            months={block.months}
                            readings={block.readings}
                        />
                    ),
                )}
            </div>
        </div>
    );
}

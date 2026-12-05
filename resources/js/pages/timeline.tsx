import { useState } from 'react';
import { Segmented } from '@/components/form';
import { PageHeader } from '@/components/page-header';
import { TimelineMonthView } from '@/components/timeline/timeline-month-view';
import { TimelineYearView } from '@/components/timeline/timeline-year-view';
import { useStored } from '@/hooks/use-stored';
import { useTranslation } from '@/hooks/use-translation';
import { yearMonthOf, type YearMonth } from '@/lib/timeline';
import type { TimelineYear } from '@/types';

type TimelineZoom = 'year' | 'month';

function toZoom(value: string): TimelineZoom {
    return value === 'month' ? 'month' : 'year';
}

export default function Timeline({
    today,
    years,
}: {
    today: string;
    years: TimelineYear[];
}) {
    const { t } = useTranslation();
    const [storedZoom, setZoom] = useStored<TimelineZoom>(
        'timeline.zoom',
        'year',
    );
    const zoom = toZoom(storedZoom);
    const [year, setYear] = useState(years[0]?.year ?? yearMonthOf(today).year);
    const [yearMonth, setYearMonth] = useState<YearMonth>(() =>
        yearMonthOf(today),
    );

    function openMonth(next: YearMonth) {
        setYearMonth(next);
        setZoom('month');
    }

    function backToYear() {
        setYear(yearMonth.year);
        setZoom('year');
    }

    return (
        <div className="flex flex-col gap-8">
            <PageHeader
                title={t('Linha do tempo')}
                description={
                    zoom === 'year'
                        ? t(
                              'Os livros de :year, mês a mês, pelo mês em que terminaram',
                              { year },
                          )
                        : undefined
                }
                actions={
                    <Segmented
                        value={zoom}
                        onChange={(next) => setZoom(toZoom(next))}
                        options={[
                            { value: 'year', label: t('Ano') },
                            { value: 'month', label: t('Mês') },
                        ]}
                    />
                }
            />
            {zoom === 'year' ? (
                <TimelineYearView
                    years={years}
                    year={year}
                    today={today}
                    onYearChange={setYear}
                    onOpenMonth={openMonth}
                />
            ) : (
                <TimelineMonthView
                    years={years}
                    today={today}
                    yearMonth={yearMonth}
                    onYearMonthChange={setYearMonth}
                    onBackToYear={backToYear}
                />
            )}
        </div>
    );
}

import { MonthFooter } from '@/components/timeline/month-footer';
import {
    MONTH_CHART_COLUMNS,
    MonthReadingRow,
} from '@/components/timeline/month-reading-row';
import { useTranslation } from '@/hooks/use-translation';
import {
    buildMonth,
    daysInMonth,
    firstReadingMonth,
    monthIndex,
    readingsInMonth,
    shiftMonth,
    yearMonthOf,
    type YearMonth,
} from '@/lib/timeline';
import { capitalize } from '@/lib/utils';
import type { TimelineYear } from '@/types';

function MonthNavButton({
    label,
    disabled,
    onClick,
    children,
}: {
    label: string;
    disabled: boolean;
    onClick: () => void;
    children: string;
}) {
    return (
        <button
            type="button"
            aria-label={label}
            disabled={disabled}
            onClick={onClick}
            className="font-display text-display font-extrabold text-muted hover:text-text disabled:opacity-30"
        >
            {children}
        </button>
    );
}

export function TimelineMonthView({
    years,
    today,
    yearMonth,
    onYearMonthChange,
    onBackToYear,
}: {
    years: TimelineYear[];
    today: string;
    yearMonth: YearMonth;
    onYearMonthChange: (yearMonth: YearMonth) => void;
    onBackToYear: () => void;
}) {
    const { t, longMonthName, number, plural } = useTranslation();
    const monthName = capitalize(longMonthName(yearMonth.month));
    const dayCount = daysInMonth(yearMonth.year, yearMonth.month);
    const firstMonth = firstReadingMonth(years);
    const canGoBack =
        firstMonth !== null && monthIndex(yearMonth) > monthIndex(firstMonth);
    const canGoForward = monthIndex(yearMonth) < monthIndex(yearMonthOf(today));
    const { rows, summary, peakReadingDay } = buildMonth(
        readingsInMonth(years, yearMonth, today),
        yearMonth,
        today,
    );

    return (
        <div className="flex flex-col gap-8">
            <div className="flex flex-col gap-4">
                <button
                    type="button"
                    onClick={onBackToYear}
                    className="self-start text-caption font-bold text-link hover:underline"
                >
                    ‹ {t('Linha do tempo')}
                </button>
                <div className="flex items-center gap-4">
                    <MonthNavButton
                        label={t('Mês anterior')}
                        disabled={!canGoBack}
                        onClick={() =>
                            onYearMonthChange(shiftMonth(yearMonth, -1))
                        }
                    >
                        ‹
                    </MonthNavButton>
                    <h2 className="font-display text-display font-extrabold">
                        {t(':month de :year', {
                            month: monthName,
                            year: yearMonth.year,
                        })}
                    </h2>
                    <MonthNavButton
                        label={t('Próximo mês')}
                        disabled={!canGoForward}
                        onClick={() =>
                            onYearMonthChange(shiftMonth(yearMonth, 1))
                        }
                    >
                        ›
                    </MonthNavButton>
                </div>
                <p className="text-body text-muted">
                    {[
                        plural(
                            summary.finished.length,
                            'livro concluído',
                            'livros concluídos',
                        ),
                        t(':pages páginas', { pages: number(summary.pages) }),
                        plural(
                            summary.activeDays,
                            'dia com leitura',
                            'dias com leitura',
                        ),
                    ].join(' · ')}
                </p>
            </div>
            <div className="flex flex-col gap-5">
                <div className={`grid gap-x-5 ${MONTH_CHART_COLUMNS}`}>
                    <span className="flex items-center gap-2 text-caption font-semibold text-muted">
                        <span className="h-2 w-[22px] rounded-full bg-heat-2" />
                        {t('páginas por dia')}
                    </span>
                    <div
                        className="grid font-mono text-label text-faint"
                        style={{
                            gridTemplateColumns: `repeat(${dayCount}, minmax(0, 1fr))`,
                        }}
                    >
                        {Array.from({ length: dayCount }, (_, index) => (
                            <span
                                key={index}
                                className={
                                    index % 5 === 0
                                        ? 'text-center'
                                        : 'text-center max-md:invisible'
                                }
                            >
                                {index + 1}
                            </span>
                        ))}
                    </div>
                </div>
                {rows.map((row) => (
                    <MonthReadingRow
                        key={row.reading.id}
                        row={row}
                        dayCount={dayCount}
                        peak={peakReadingDay}
                        monthName={longMonthName(yearMonth.month)}
                    />
                ))}
            </div>
            <MonthFooter summary={summary} />
        </div>
    );
}

import type { TimelineReading, TimelineYear } from '@/types';

const DAY_MS = 86_400_000;
const MONTHS_PER_YEAR = 12;

export type YearMonth = { year: number; month: number };

export type IdleReading = { reading: TimelineReading; startedHere: boolean };

/** A month with finished books, or consecutive months without any. */
export type YearBlock =
    | { kind: 'month'; month: number; readings: TimelineReading[] }
    | { kind: 'idle'; months: number[]; readings: IdleReading[] };

export type MonthRow = {
    reading: TimelineReading;
    /** Pages read on each day of the month, from day 1. */
    days: number[];
    pages: number;
};

export type MonthSummary = {
    finished: TimelineReading[];
    pages: number;
    activeDays: number;
    peakDay: number;
    ratings: number[];
};

export function isOngoing(reading: TimelineReading): boolean {
    return reading.status === 'reading';
}

function yearOf(date: string): number {
    return Number(date.slice(0, 4));
}

function monthOf(date: string): number {
    return Number(date.slice(5, 7));
}

function dayOf(date: string): number {
    return Number(date.slice(8, 10));
}

export function yearMonthOf(date: string): YearMonth {
    return { year: yearOf(date), month: monthOf(date) };
}

export function monthIndex({ year, month }: YearMonth): number {
    return year * MONTHS_PER_YEAR + month - 1;
}

export function shiftMonth(yearMonth: YearMonth, delta: number): YearMonth {
    const index = monthIndex(yearMonth) + delta;

    return {
        year: Math.floor(index / MONTHS_PER_YEAR),
        month: (index % MONTHS_PER_YEAR) + 1,
    };
}

export function daysInMonth(year: number, month: number): number {
    return new Date(Date.UTC(year, month, 0)).getUTCDate();
}

function monthPrefix({ year, month }: YearMonth): string {
    return `${year}-${String(month).padStart(2, '0')}`;
}

function monthStart(yearMonth: YearMonth): string {
    return `${monthPrefix(yearMonth)}-01`;
}

function monthEnd(yearMonth: YearMonth): string {
    const day = String(daysInMonth(yearMonth.year, yearMonth.month)).padStart(
        2,
        '0',
    );

    return `${monthPrefix(yearMonth)}-${day}`;
}

/** The day a reading counts under: its end, or today while it is still in progress. */
function endDayOf(reading: TimelineReading, today: string): string {
    return reading.finished_at ?? today;
}

function utcDay(date: string): number {
    const [year, month, day] = date.split('-').map(Number);

    return Date.UTC(year, month - 1, day);
}

/** Days from the first to the last one, both counted. */
export function readingDays(reading: TimelineReading, today: string): number {
    const end = endDayOf(reading, today);

    return (utcDay(end) - utcDay(reading.started_at)) / DAY_MS + 1;
}

function sortedByStart(readings: TimelineReading[]): TimelineReading[] {
    return [...readings].sort(
        (a, b) => a.started_at.localeCompare(b.started_at) || a.id - b.id,
    );
}

function overlapping(
    readings: TimelineReading[],
    first: string,
    last: string,
    today: string,
): TimelineReading[] {
    return readings.filter(
        (reading) =>
            reading.started_at <= last && endDayOf(reading, today) >= first,
    );
}

/** Readings shown under the year they ended (or today's year while ongoing), oldest end first. */
function readingsEndingIn(
    years: TimelineYear[],
    year: number,
    today: string,
): TimelineReading[] {
    return (years.find((group) => group.year === year)?.readings ?? [])
        .filter((reading) => yearOf(endDayOf(reading, today)) === year)
        .sort(
            (a, b) =>
                endDayOf(a, today).localeCompare(endDayOf(b, today)) ||
                a.id - b.id,
        );
}

/** The month a reading counts under in its year: the one it ended in. */
function endMonthOf(reading: TimelineReading, today: string): number {
    return monthOf(endDayOf(reading, today));
}

/** A reading that started in an earlier year is listed from January. */
function startMonthIn(reading: TimelineReading, year: number): number {
    return yearOf(reading.started_at) === year
        ? monthOf(reading.started_at)
        : 1;
}

/**
 * The year view from its last month back to its first one that has any reading.
 * Months without finished books merge into one idle block.
 */
export function yearBlocks(
    years: TimelineYear[],
    year: number,
    today: string,
): YearBlock[] {
    const yearReadings =
        years.find((group) => group.year === year)?.readings ?? [];

    if (yearReadings.length === 0) {
        return [];
    }

    const endingReadings = readingsEndingIn(years, year, today);
    const firstMonth = Math.min(
        ...yearReadings.map((reading) => startMonthIn(reading, year)),
    );
    const lastMonth = yearOf(today) === year ? monthOf(today) : 12;
    const blocks: YearBlock[] = [];

    for (let month = lastMonth; month >= firstMonth; month--) {
        const readings = endingReadings.filter(
            (reading) => endMonthOf(reading, today) === month,
        );

        if (readings.length > 0) {
            blocks.push({ kind: 'month', month, readings });
            continue;
        }

        const previous = blocks[blocks.length - 1];

        if (previous?.kind === 'idle') {
            previous.months.push(month);
        } else {
            blocks.push({ kind: 'idle', months: [month], readings: [] });
        }
    }

    return blocks.map((block) => {
        if (block.kind === 'month') {
            return block;
        }

        const first = monthStart({ year, month: Math.min(...block.months) });
        const last = monthEnd({ year, month: Math.max(...block.months) });

        return {
            ...block,
            readings: overlapping(yearReadings, first, last, today).map(
                (reading) => ({
                    reading,
                    startedHere: reading.started_at >= first,
                }),
            ),
        };
    });
}

/** Readings with at least one day in the month, oldest start first. */
export function readingsInMonth(
    years: TimelineYear[],
    yearMonth: YearMonth,
    today: string,
): TimelineReading[] {
    const seen = new Map<number, TimelineReading>();

    years.forEach(({ readings }) =>
        readings.forEach((reading) => seen.set(reading.id, reading)),
    );

    return sortedByStart(
        overlapping(
            [...seen.values()],
            monthStart(yearMonth),
            monthEnd(yearMonth),
            today,
        ),
    );
}

/** The first month with any reading, or null when the timeline is empty. */
export function firstReadingMonth(years: TimelineYear[]): YearMonth | null {
    const starts = years.flatMap(({ readings }) =>
        readings.map((reading) => reading.started_at),
    );

    if (starts.length === 0) {
        return null;
    }

    return yearMonthOf(starts.reduce((a, b) => (a < b ? a : b)));
}

/**
 * Pages of the readings listed for the month. A finished book counts its full length;
 * a book still being read or abandoned counts only the pages read in this month. Null
 * when no reading has a count, which happens only for finished books without a page count.
 */
export function monthPagesTotal(
    readings: TimelineReading[],
    yearMonth: YearMonth,
): number | null {
    const known = readings.flatMap((reading) => {
        const pages =
            reading.status === 'read'
                ? reading.pages
                : pagesReadIn(reading, yearMonth);

        return pages === null ? [] : [pages];
    });

    return known.length === 0 ? null : sumOf(known);
}

function sumOf(values: number[]): number {
    return values.reduce((total, value) => total + value, 0);
}

function pagesReadIn(reading: TimelineReading, yearMonth: YearMonth): number {
    const prefix = monthPrefix(yearMonth);

    return sumOf(
        reading.daily_pages
            .filter(({ day }) => day.startsWith(prefix))
            .map(({ pages }) => pages),
    );
}

function pagesPerDayOf(
    reading: TimelineReading,
    yearMonth: YearMonth,
): number[] {
    const prefix = monthPrefix(yearMonth);
    const days = Array.from(
        { length: daysInMonth(yearMonth.year, yearMonth.month) },
        () => 0,
    );

    reading.daily_pages
        .filter(({ day }) => day.startsWith(prefix))
        .forEach(({ day, pages }) => {
            days[dayOf(day) - 1] += pages;
        });

    return days;
}

/** Rows of the month view, and the summary of the books finished in it. */
export function buildMonth(
    readings: TimelineReading[],
    yearMonth: YearMonth,
    today: string,
): { rows: MonthRow[]; summary: MonthSummary; peakReadingDay: number } {
    const rows = readings.map((reading) => {
        const days = pagesPerDayOf(reading, yearMonth);

        return { reading, days, pages: sumOf(days) };
    });
    const prefix = monthPrefix(yearMonth);
    const finished = rows
        .map((row) => row.reading)
        .filter(
            (reading) =>
                reading.status === 'read' &&
                endDayOf(reading, today).startsWith(prefix),
        )
        .sort((a, b) => endDayOf(a, today).localeCompare(endDayOf(b, today)));
    const perDay = Array.from(
        { length: daysInMonth(yearMonth.year, yearMonth.month) },
        (_, index) => sumOf(rows.map((row) => row.days[index])),
    );

    return {
        rows,
        summary: {
            finished,
            pages: sumOf(perDay),
            activeDays: perDay.filter((pages) => pages > 0).length,
            peakDay: Math.max(0, ...perDay),
            ratings: finished.flatMap((reading) =>
                reading.rating === null ? [] : [reading.rating],
            ),
        },
        peakReadingDay: Math.max(0, ...rows.flatMap((row) => row.days)),
    };
}

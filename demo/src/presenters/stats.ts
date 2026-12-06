import { monthNames } from '@/lib/i18n';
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
import { authorNamesOf, bookCoverUrl, bookOf } from '../domain/books';
import { readingSpanDays } from '../domain/progress';
import type { ReadModel } from '../domain/read-model';
import { forecast, heatmap, indicators, streaks } from '../domain/stats';
import {
    authorCounts,
    authorTotal,
    bestMonth,
    bucketTotals,
    fastestReading,
    genreCounts,
    longestReading,
} from '../domain/stats-books';
import {
    calendarPeriod,
    firstActivityDay,
    historyPeriod,
    pickYear,
    type StatsPeriod,
    yearPeriod,
    yearsWithActivity,
} from '../domain/stats-period';
import type { ReadingRow } from '../state/types';
import { nullableDayOf, yearOf } from '../support/day';
import { monthFullName, monthNumberOf } from '../support/months';

const HISTORY_SELECTION = 'all';
const MIN_HISTORY_YEARS = 2;

type StatsProps = {
    selected: string;
    years: number[];
    indicators: Indicators;
    monthly: MonthlyBar[];
    genres: NamedCount[];
    authors: AuthorsSummary;
    extremes: { fastest: ReadingRef | null; longest: ReadingRef | null };
    streak: Streak;
    calendar: CalendarDay[];
    forecast: Forecast | null;
};

/** StatsPresenter::reading: one finished reading as a card. */
export function readingRef(model: ReadModel, reading: ReadingRow): ReadingRef {
    const book = bookOf(model, reading.book_id);

    return {
        id: book.id,
        title: book.title,
        authors: authorNamesOf(model, book.id),
        genre: book.genre,
        cover_url: bookCoverUrl(book),
        rating: reading.rating,
        pages: book.pages,
        days: readingSpanDays(reading),
        finished_at: nullableDayOf(reading.finished_at),
    };
}

export function optionalReadingRef(
    model: ReadModel,
    reading: ReadingRow | null,
): ReadingRef | null {
    return reading === null ? null : readingRef(model, reading);
}

/** The month with the most finished books, labelled with its full name. */
export function bestMonthCount(
    model: ReadModel,
    period: StatsPeriod,
): NamedCount | null {
    const best = bestMonth(model, period);

    if (best === null) {
        return null;
    }

    return {
        label: monthFullName(model.locale, monthNumberOf(best.month)),
        count: best.count,
    };
}

function bucketLabel(model: ReadModel, key: string, history: boolean): string {
    if (history) {
        return key;
    }

    return monthNames(model.locale)[monthNumberOf(key) - 1];
}

function bucketName(model: ReadModel, key: string, history: boolean): string {
    if (history) {
        return key;
    }

    return monthFullName(model.locale, monthNumberOf(key));
}

function monthlyBars(model: ReadModel, period: StatsPeriod): MonthlyBar[] {
    return bucketTotals(model, period).map((bucket) => ({
        label: bucketLabel(model, bucket.key, period.history),
        name: bucketName(model, bucket.key, period.history),
        books: bucket.books,
        pages: bucket.pages,
    }));
}

function authorsSummary(model: ReadModel, period: StatsPeriod): AuthorsSummary {
    const ranked = authorCounts(model, period);
    const topCount = ranked[0]?.count;

    return {
        total: authorTotal(model, period),
        leaders: ranked.filter((author) => author.count === topCount),
    };
}

function selectedPeriod(
    model: ReadModel,
    history: boolean,
    year: number,
): StatsPeriod {
    return history
        ? historyPeriod(firstActivityDay(model), model.today)
        : yearPeriod(year, model.today);
}

export function statsProps(
    model: ReadModel,
    requested: string | null,
): StatsProps {
    const years = yearsWithActivity(model);
    const history =
        requested === HISTORY_SELECTION && years.length >= MIN_HISTORY_YEARS;
    const year = pickYear(requested, years, yearOf(model.today));
    const period = selectedPeriod(model, history, year);

    return {
        selected: history ? HISTORY_SELECTION : String(year),
        years,
        indicators: indicators(model, period),
        monthly: monthlyBars(model, period),
        genres: genreCounts(model, period),
        authors: authorsSummary(model, period),
        extremes: {
            fastest: optionalReadingRef(model, fastestReading(model, period)),
            longest: optionalReadingRef(model, longestReading(model, period)),
        },
        streak: streaks(model, period),
        calendar: heatmap(model, calendarPeriod(period, model.today)),
        forecast: forecast(model, period),
    };
}

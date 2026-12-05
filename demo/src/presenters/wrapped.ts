import type { NamedCount, ReadingRef, Streak, WrappedStreak } from '@/types';
import { bookOf } from '../domain/books';
import { indicators, streaks } from '../domain/stats';
import { defaultYear } from '../domain/stats-year';
import type { ReadModel } from '../domain/read-model';
import {
    fastestReading,
    genreCounts,
    longestReading,
    rereadsIn,
    topRated,
} from '../domain/stats-books';
import {
    pickYear,
    type StatsPeriod,
    yearPeriod,
    yearsWithActivity,
} from '../domain/stats-period';
import { compareText } from '../support/collections';
import { bestMonthCount, optionalReadingRef, readingRef } from './stats';

const TOP_LIMIT = 5;

type WrappedProps = {
    year: number;
    years: number[];
    summary: {
        books_read: number;
        pages_read: number;
        pages_per_day: number | null;
    };
    genre: NamedCount | null;
    fastest: ReadingRef | null;
    longest: ReadingRef | null;
    best_month: NamedCount | null;
    streak: WrappedStreak;
    top: ReadingRef[];
    rereads: string[];
};

function longestStreakOf(streak: Streak): WrappedStreak {
    return {
        length: streak.longest,
        from: streak.longest_from,
        to: streak.longest_to,
    };
}

/** Titles of the rereads, in the order they were finished. */
function rereadTitles(model: ReadModel, period: StatsPeriod): string[] {
    return rereadsIn(model, period)
        .sort(
            (left, right) =>
                compareText(left.finished_at, right.finished_at) ||
                left.id - right.id,
        )
        .map((reading) => bookOf(model, reading.book_id).title);
}

export function wrappedProps(
    model: ReadModel,
    requested: string | null,
): WrappedProps {
    const years = yearsWithActivity(model);
    const year = pickYear(requested, years, defaultYear(model));
    const period = yearPeriod(year, model.today);
    const totals = indicators(model, period);

    return {
        year,
        years,
        summary: {
            books_read: totals.books_read,
            pages_read: totals.pages_read,
            pages_per_day: totals.pages_per_day,
        },
        genre: genreCounts(model, period).at(0) ?? null,
        fastest: optionalReadingRef(model, fastestReading(model, period)),
        longest: optionalReadingRef(model, longestReading(model, period)),
        best_month: bestMonthCount(model, period),
        streak: longestStreakOf(streaks(model, period)),
        top: topRated(model, period, TOP_LIMIT).map((reading) =>
            readingRef(model, reading),
        ),
        rereads: rereadTitles(model, period),
    };
}

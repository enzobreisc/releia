import type {
    PinnedBook,
    PinOption,
    ProfileTotals,
    YearSummary,
} from '@/components/profile/types';
import type { CalendarDay, SpineBook } from '@/types';
import {
    MAX_PINS,
    pinnedBooks,
    pinnedIds,
    readerDetails,
    type ReaderDetails,
} from '../domain/profile-reads';
import type { ReadModel } from '../domain/read-model';
import { bookOf } from '../domain/books';
import { goalsOf } from '../domain/goals';
import { heatmap, indicators, streaks } from '../domain/stats';
import { concludedReadings } from '../domain/stats-books';
import {
    firstActivityDay,
    historyPeriod,
    pickYear,
    type StatsPeriod,
    yearPeriod,
    yearsWithActivity,
} from '../domain/stats-period';
import { compareText } from '../support/collections';
import { yearOf } from '../support/day';
import { bookCard, spineBook } from './books';

const MONTH_KEY_LENGTH = 7;

type ProfileProps = {
    reader: ReaderDetails;
    since: string;
    totals: ProfileTotals;
    pinned: PinnedBook[];
    pin_options: PinOption[];
    pin_limit: number;
    years: number[];
    year: number;
    year_books: SpineBook[];
    year_goal: number | null;
    calendar: CalendarDay[];
    year_summary: YearSummary;
};

function asciiLowercase(text: string): string {
    return text.replace(/[A-Z]/g, (letter) => letter.toLowerCase());
}

/** Books that can still be pinned, by title ignoring ASCII case (SQLite NOCASE). */
function pinOptions(model: ReadModel): PinOption[] {
    const pinned = new Set(pinnedIds(model));

    return model.state.tables.books
        .filter((book) => !pinned.has(book.id))
        .sort(
            (left, right) =>
                compareText(
                    asciiLowercase(left.title),
                    asciiLowercase(right.title),
                ) || left.id - right.id,
        )
        .map(({ id, title }) => ({ id, title }));
}

/** ProfileService::finishedIn: one spine per book, in the order the books were finished. */
function yearBooks(model: ReadModel, period: StatsPeriod): SpineBook[] {
    const seen = new Set<number>();

    return concludedReadings(model, period)
        .sort(
            (left, right) =>
                compareText(left.finished_at, right.finished_at) ||
                left.id - right.id,
        )
        .filter((reading) => {
            if (seen.has(reading.book_id)) {
                return false;
            }

            seen.add(reading.book_id);

            return true;
        })
        .map((reading) => ({
            ...spineBook(model, bookOf(model, reading.book_id)),
            is_lying_down: false,
        }));
}

export function profileProps(
    model: ReadModel,
    requestedYear: string | null,
): ProfileProps {
    const history = historyPeriod(firstActivityDay(model), model.today);
    const years = yearsWithActivity(model);
    const year = pickYear(requestedYear, years, yearOf(model.today));
    const period = yearPeriod(year, model.today);
    const totals = indicators(model, history);

    return {
        reader: readerDetails(model),
        since: history.start.slice(0, MONTH_KEY_LENGTH),
        totals: {
            books_read: totals.books_read,
            pages_read: totals.pages_read,
            longest_streak: streaks(model, history).longest,
        },
        pinned: pinnedBooks(model).map((book) => bookCard(model, book)),
        pin_options: pinOptions(model),
        pin_limit: MAX_PINS,
        years,
        year,
        year_books: yearBooks(model, period),
        year_goal: year === yearOf(model.today) ? goalsOf(model).yearly : null,
        calendar: heatmap(model, period),
        year_summary: {
            reading_days: indicators(model, period).reading_days,
            longest_streak: streaks(model, period).longest,
        },
    };
}

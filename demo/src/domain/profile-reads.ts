import type { BookRow, ReadingRow } from '../state/types';
import { compareText } from '../support/collections';
import { dayOf } from '../support/day';
import { intValue } from '../support/php-cast';
import { bookOf, readingsOfBook } from './books';
import { readerName } from './profile';
import type { ReadModel } from './read-model';
import { readingOf } from './readings';
import { readSetting } from './settings';
import { sessionPagesOf } from './stats-sessions';

export const PINS_SETTING = 'pinned_books';
export const READER_SETTING = 'reader';
export const MAX_PINS = 6;

const ACTIVITY_LIMIT = 5;

export type ReaderDetails = { name: string | null; bio: string | null };

export type ActivityEvent =
    | {
          type: 'finished';
          book_id: number;
          title: string;
          date: string;
          rating: number | null;
      }
    | {
          type: 'session';
          book_id: number;
          title: string;
          date: string;
          pages: number;
      }
    | {
          type: 'added';
          book_id: number | null;
          title: string | null;
          date: string;
          count: number;
      }
    | {
          type: 'reread';
          book_id: number;
          title: string;
          date: string;
      };

/** ProfileService::reader: name and bio, each null until saved. */
export function readerDetails(model: ReadModel): ReaderDetails {
    const stored = readSetting(model, READER_SETTING);
    const bio =
        typeof stored === 'object' && stored !== null
            ? (stored as Record<string, unknown>).bio
            : null;

    return {
        name: readerName(model),
        bio: typeof bio === 'string' ? bio : null,
    };
}

/** Pinned ids in pin order; ids of books that no longer exist are dropped. */
export function pinnedIds(model: ReadModel): number[] {
    const stored = readSetting(model, PINS_SETTING);

    if (!Array.isArray(stored)) {
        return [];
    }

    return (stored as unknown[])
        .map(intValue)
        .filter((id) => model.bookById.has(id));
}

export function pinnedBooks(model: ReadModel): BookRow[] {
    return pinnedIds(model).map((id) => bookOf(model, id));
}

function finishedEvents(model: ReadModel): ActivityEvent[] {
    return model.state.tables.readings
        .filter(
            (reading): reading is ReadingRow & { finished_at: string } =>
                reading.status === 'read' && reading.finished_at !== null,
        )
        .sort(
            (left, right) =>
                compareText(right.finished_at, left.finished_at) ||
                right.id - left.id,
        )
        .slice(0, ACTIVITY_LIMIT)
        .map((reading): ActivityEvent => {
            const book = bookOf(model, reading.book_id);

            return {
                type: 'finished',
                book_id: book.id,
                title: book.title,
                date: dayOf(reading.finished_at),
                rating: reading.rating,
            };
        });
}

type SessionDay = { book_id: number; date: string; pages: number };

/** Sessions of one book on one day are summed, newest day first, then the higher book id. */
function sessionDays(model: ReadModel): SessionDay[] {
    const days = new Map<string, SessionDay>();

    for (const session of model.state.tables.reading_sessions) {
        const bookId = readingOf(model, session.reading_id).book_id;
        const date = dayOf(session.read_on);
        const key = `${bookId}|${date}`;
        const day = days.get(key) ?? { book_id: bookId, date, pages: 0 };

        days.set(key, { ...day, pages: day.pages + sessionPagesOf(session) });
    }

    return [...days.values()].sort(
        (left, right) =>
            compareText(right.date, left.date) || right.book_id - left.book_id,
    );
}

function sessionEvents(model: ReadModel): ActivityEvent[] {
    return sessionDays(model)
        .slice(0, ACTIVITY_LIMIT)
        .map((day): ActivityEvent => {
            const book = bookOf(model, day.book_id);

            return {
                type: 'session',
                book_id: book.id,
                title: book.title,
                date: day.date,
                pages: day.pages,
            };
        });
}

type ReadingEntry = {
    book_id: number;
    title: string;
    day: string;
    startedOn: string | null;
    isFirst: boolean;
};

/** Every reading, newest first; the first reading of a book is the one that adds it. */
function readingEntries(model: ReadModel): ReadingEntry[] {
    return [...model.state.tables.readings]
        .sort(
            (left, right) =>
                compareText(right.created_at, left.created_at) ||
                right.id - left.id,
        )
        .map((reading) => {
            const book = bookOf(model, reading.book_id);
            const firstId = Math.min(
                ...readingsOfBook(model, reading.book_id).map(
                    (other) => other.id,
                ),
            );

            return {
                book_id: book.id,
                title: book.title,
                day: dayOf(reading.created_at),
                startedOn:
                    reading.started_at === null
                        ? null
                        : dayOf(reading.started_at),
                isFirst: firstId === reading.id,
            };
        });
}

/** Books added on the same day form one event; the book is given only when the day has one. */
function addedEvents(entries: readonly ReadingEntry[]): ActivityEvent[] {
    const days = new Map<string, ReadingEntry[]>();

    for (const entry of entries.filter((reading) => reading.isFirst)) {
        days.set(entry.day, [...(days.get(entry.day) ?? []), entry]);
    }

    return [...days.entries()]
        .slice(0, ACTIVITY_LIMIT)
        .map(([date, added]): ActivityEvent => {
            const single = added.length === 1 ? added[0] : undefined;

            return {
                type: 'added',
                book_id: single?.book_id ?? null,
                title: single?.title ?? null,
                date,
                count: added.length,
            };
        });
}

/** A reread is an event only once it has started, and is dated by its start. */
function rereadEvents(entries: readonly ReadingEntry[]): ActivityEvent[] {
    return entries
        .filter(
            (reading): reading is ReadingEntry & { startedOn: string } =>
                !reading.isFirst && reading.startedOn !== null,
        )
        .sort((left, right) => compareText(right.startedOn, left.startedOn))
        .slice(0, ACTIVITY_LIMIT)
        .map((reading): ActivityEvent => ({
            type: 'reread',
            book_id: reading.book_id,
            title: reading.title,
            date: reading.startedOn,
        }));
}

/**
 * The newest finished readings, sessions, rereads and added books, newest day first. Each kind
 * is cut to the limit before the merge, as ProfileService does; on a tie the merge keeps the
 * order finished, session, reread, added.
 */
export function recentActivity(model: ReadModel): ActivityEvent[] {
    const entries = readingEntries(model);

    return [
        ...finishedEvents(model),
        ...sessionEvents(model),
        ...rereadEvents(entries),
        ...addedEvents(entries),
    ]
        .sort((left, right) => compareText(right.date, left.date))
        .slice(0, ACTIVITY_LIMIT);
}

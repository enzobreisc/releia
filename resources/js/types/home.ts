import type { Suggestion } from './suggestions';
import type { ReadingHistory, ReadingSummary, YearGoal } from './reading';
import type { CalendarDay } from './stats';
import type { LiveSessionDay, LiveSessionTimer } from './live-session';

export type HomeToday = LiveSessionDay & {
    streak: number;
};

export type HomeLiveSession = {
    title: string;
    timer: LiveSessionTimer;
};

/** A reading in progress, with its place in the book's history and the last finished reading before it. */
export type HomeReading = ReadingSummary & {
    history: ReadingHistory;
    previous: ReadingHistory | null;
};

export type QueuedBook = {
    book_id: number;
    title: string;
    authors: string;
    cover_url: string | null;
    pages: number | null;
};

export type CalendarSummary = {
    reading_days: number;
    pages: number;
};

export type HomeProps = {
    reader_name: string | null;
    is_library_empty: boolean;
    reading: HomeReading[];
    goal: YearGoal;
    today: HomeToday;
    live_session: HomeLiveSession | null;
    /** The first three books in the queue. */
    queue: QueuedBook[];
    /** Every day of the current year. */
    calendar: CalendarDay[];
    calendar_summary: CalendarSummary;
    suggestion: Suggestion | null;
};

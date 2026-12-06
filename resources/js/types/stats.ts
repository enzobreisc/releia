/** A finished (or pinned) reading with its book data, as Inertia sends it. */
export type ReadingRef = {
    id: number;
    title: string;
    authors: string;
    genre: string | null;
    cover_url: string | null;
    rating: number | null;
    pages: number | null;
    days: number | null;
    finished_at: string | null;
};

export type NamedCount = {
    label: string;
    count: number;
};

export type CalendarDay = {
    date: string;
    pages: number;
    level: number;
};

export type MonthlyBar = {
    label: string;
    name: string;
    books: number;
    pages: number;
};

export type AuthorsSummary = {
    total: number;
    /** Every author sharing the top count, alphabetically; empty when nothing was read. */
    leaders: NamedCount[];
};

export type Indicators = {
    books_read: number;
    /** Rereads already included in books_read. */
    rereads: number;
    pages_read: number;
    pages_per_day: number | null;
    pages_per_reading_day: number | null;
    reading_days: number;
    days_per_book: number | null;
};

export type Streak = {
    current: number;
    longest: number;
    longest_from: string | null;
    longest_to: string | null;
};

export type WrappedStreak = {
    length: number;
    from: string | null;
    to: string | null;
};

export type Forecast = {
    projection: number;
    goal: number | null;
    books: number;
};

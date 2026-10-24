/** Finished (or pinned) reading with the book's data, as Inertia sends it. */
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
    count: number;
};

export type Indicators = {
    books_read: number;
    /** Rereads, already counted in books_read. */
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
};

export type Forecast = {
    projection: number;
    goal: number | null;
    books: number;
};

export type AuthorPace = {
    name: string;
    pages_per_hour: number;
};

/** Reading patterns; each one is null until there is enough data for it. */
export type PaceInsights = {
    weekday: { label: string; pages: number } | null;
    day_part: {
        label: string;
        pages_per_hour: number;
        difference_percent: number;
    } | null;
    authors: { fastest: AuthorPace; slowest: AuthorPace } | null;
};

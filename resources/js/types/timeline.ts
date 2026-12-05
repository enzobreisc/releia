export type TimelineStatus = 'reading' | 'read' | 'abandoned';

export type TimelineReading = {
    id: number;
    book_id: number;
    title: string;
    authors: string;
    cover_url: string | null;
    /** Null when the book has no page count. */
    pages: number | null;
    rating: number | null;
    status: TimelineStatus;
    is_reread: boolean;
    started_at: string;
    /** Null while the book is still being read. */
    finished_at: string | null;
    /** Pages read per day, ascending, only for days with a session. */
    daily_pages: TimelineDailyPages[];
};

export type TimelineDailyPages = {
    day: string;
    pages: number;
};

export type TimelineYear = {
    year: number;
    readings: TimelineReading[];
};

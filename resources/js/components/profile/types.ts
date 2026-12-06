export type PinnedBook = {
    id: number;
    title: string;
    cover_url: string | null;
};

export type PinOption = { id: number; title: string };

export type Reader = { name: string | null; bio: string | null };

export type ProfileTotals = {
    books_read: number;
    pages_read: number;
    longest_streak: number;
};

export type YearSummary = {
    reading_days: number;
    longest_streak: number;
};

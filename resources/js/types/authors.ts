export type AuthorIndexBook = {
    id: number;
    title: string;
    cover_url: string | null;
    is_read: boolean;
};

export type AuthorIndexEntry = {
    id: number;
    name: string;
    owned: number;
    read: number;
    pages_read: number;
    average_rating: number | null;
    last_finished_title: string | null;
    /** Day the last finished book was finished; null when that date is unknown. */
    last_finished_on: string | null;
    /** Chip for an author with no finished book: the most active status of their books. */
    status: string | null;
    books: AuthorIndexBook[];
};

export type AuthorSummary = {
    read: number;
    pages_read: number;
    average_rating: number | null;
};

/** A book of the author page, with the progress and dates of its current reading. */
export type AuthorShelfBook = {
    id: number;
    title: string;
    cover_url: string | null;
    status: string | null;
    status_label: string | null;
    rating: number | null;
    pages: number | null;
    published_year: number | null;
    current_page: number;
    percent: number | null;
    started_at: string | null;
    finished_at: string | null;
};

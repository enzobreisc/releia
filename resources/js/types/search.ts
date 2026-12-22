export type SearchBook = {
    id: number;
    title: string;
    authors: string;
    cover_url: string | null;
    status_label: string | null;
    url: string;
};

export type SearchAuthor = {
    id: number;
    name: string;
    books_count: number;
    url: string;
};

export type SearchResults = { books: SearchBook[]; authors: SearchAuthor[] };

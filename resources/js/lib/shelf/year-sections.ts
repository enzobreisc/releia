import type { LibraryBook } from '@/types';

export type YearShelfKind = 'year' | 'undated' | 'open';

export type YearShelfSection = {
    key: string;
    kind: YearShelfKind;
    year: number | null;
    /** Copies with the posture the year view draws: reading stands, the rest of the open shelf lies down. */
    books: LibraryBook[];
    pages: number;
    /** The first book being read in the open shelf leans against its neighbours. */
    leaningBookId: number | null;
};

function sumPages(books: LibraryBook[]): number {
    return books.reduce((total, book) => total + (book.pages ?? 0), 0);
}

function section(
    kind: YearShelfKind,
    year: number | null,
    books: LibraryBook[],
): YearShelfSection {
    return {
        key: year === null ? kind : String(year),
        kind,
        year,
        books,
        pages: sumPages(books),
        leaningBookId:
            books.find((book) => book.status === 'reading')?.id ?? null,
    };
}

function distinctYears(books: LibraryBook[]): number[] {
    const years = new Set(
        books
            .map((book) => book.shelf_year)
            .filter((year): year is number => year !== null),
    );

    return [...years].sort((a, b) => b - a);
}

/** Years newest first, then the read books without a date, then everything still open. */
export function buildYearSections(books: LibraryBook[]): YearShelfSection[] {
    const read = books
        .filter((book) => book.status === 'read')
        .map((book) => ({ ...book, is_lying_down: false }));
    const open = books
        .filter((book) => book.status !== 'read')
        .map((book) => ({ ...book, is_lying_down: book.status !== 'reading' }));

    const yearSections = distinctYears(read).map((year) =>
        section(
            'year',
            year,
            read.filter((book) => book.shelf_year === year),
        ),
    );
    const undated = section(
        'undated',
        null,
        read.filter((book) => book.shelf_year === null),
    );
    const openSection = section('open', null, open);

    return [...yearSections, undated, openSection].filter(
        (candidate) => candidate.books.length > 0,
    );
}

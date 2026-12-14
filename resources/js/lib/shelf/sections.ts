import type { BookcaseShelf, LibraryBook, SpineBook } from '@/types';

/** One part of the bookcase as drawn: a named shelf, the tray of books on no shelf, or a nameless wall. */
export type ShelfSection = {
    key: string;
    shelfId: number | null;
    name: string | null;
    isTray: boolean;
    books: SpineBook[];
};

export function unshelvedSection(books: SpineBook[]): ShelfSection {
    return {
        key: 'unshelved',
        shelfId: null,
        name: null,
        isTray: false,
        books,
    };
}

function traySection(books: SpineBook[]): ShelfSection {
    return {
        key: 'tray',
        shelfId: null,
        name: null,
        isTray: true,
        books,
    };
}

export function buildSections(
    books: LibraryBook[],
    shelves: BookcaseShelf[],
): ShelfSection[] {
    const ordered = [...books].sort((a, b) => a.shelf_rank - b.shelf_rank);
    const shelfIds = new Set(shelves.map((shelf) => shelf.id));
    const shelfSections = shelves.map((shelf): ShelfSection => ({
        key: String(shelf.id),
        shelfId: shelf.id,
        name: shelf.name,
        isTray: false,
        books: ordered.filter((book) => book.bookshelf_id === shelf.id),
    }));
    const trayBooks = ordered.filter(
        (book) =>
            book.bookshelf_id === null || !shelfIds.has(book.bookshelf_id),
    );

    return [traySection(trayBooks), ...shelfSections];
}

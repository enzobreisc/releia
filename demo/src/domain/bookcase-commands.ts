import { localDateTime } from '../state/dates';
import type { BookRow, BookshelfRow, DemoTables } from '../state/types';

function nextBookshelfId(tables: DemoTables): number {
    return 1 + Math.max(0, ...tables.bookshelves.map((shelf) => shelf.id));
}

/** Bookshelf::create: a free shelf at the end of the bookcase. */
export function addShelf(tables: DemoTables, name: string, now: Date): void {
    const timestamp = localDateTime(now);
    const lastPosition = Math.max(
        0,
        ...tables.bookshelves.map((shelf) => shelf.position),
    );

    tables.bookshelves.push({
        id: nextBookshelfId(tables),
        name,
        position: lastPosition + 1,
        created_at: timestamp,
        updated_at: timestamp,
    });
}

export function renameShelf(
    shelf: BookshelfRow,
    name: string,
    now: Date,
): void {
    shelf.name = name;
    shelf.updated_at = localDateTime(now);
}

/** Bookcase::removeShelf: the books on the shelf are left on no shelf. */
export function removeShelf(tables: DemoTables, shelf: BookshelfRow): void {
    for (const book of tables.books) {
        if (book.bookshelf_id === shelf.id) {
            book.bookshelf_id = null;
        }
    }
    tables.bookshelves = tables.bookshelves.filter(
        (other) => other.id !== shelf.id,
    );
}

/** Bookcase::placeOn: null takes the book off its shelf. */
export function placeBookOn(book: BookRow, shelfId: number | null): void {
    book.bookshelf_id = shelfId;
}

/** Book posture. updated_at stays put, since it versions the cover URL. */
export function setLyingDown(book: BookRow, isLyingDown: boolean): void {
    book.is_lying_down = isLyingDown ? 1 : 0;
}

import type { BookshelfRow, DemoTables } from '../state/types';

export function findBookshelf(
    tables: DemoTables,
    id: number,
): BookshelfRow | undefined {
    return tables.bookshelves.find((shelf) => shelf.id === id);
}

export function shelvesInOrder(tables: DemoTables): BookshelfRow[] {
    return [...tables.bookshelves].sort(
        (left, right) => left.position - right.position || left.id - right.id,
    );
}

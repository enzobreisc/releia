import type { NavItem, SearchAuthor, SearchBook } from '@/types';

export type PaletteEntry =
    | { kind: 'screen'; id: string; href: string; item: NavItem }
    | { kind: 'book'; id: string; href: string; book: SearchBook }
    | { kind: 'author'; id: string; href: string; author: SearchAuthor };

export type PaletteEntryKind = PaletteEntry['kind'];

export const PALETTE_KINDS: PaletteEntryKind[] = ['screen', 'book', 'author'];

export function normalizeForMatch(value: string): string {
    return value
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase();
}

/** Screens first, then books, then authors: the order the arrow keys walk. */
export function buildPaletteEntries(
    screens: NavItem[],
    books: SearchBook[],
    authors: SearchAuthor[],
): PaletteEntry[] {
    return [
        ...screens.map((item): PaletteEntry => ({
            kind: 'screen',
            id: `screen-${item.href}`,
            href: item.href,
            item,
        })),
        ...books.map((book): PaletteEntry => ({
            kind: 'book',
            id: `book-${book.id}`,
            href: book.url,
            book,
        })),
        ...authors.map((author): PaletteEntry => ({
            kind: 'author',
            id: `author-${author.id}`,
            href: author.url,
            author,
        })),
    ];
}

import { afterAll, beforeEach, describe, expect, it } from 'vite-plus/test';
import type { HttpMethod } from '../src/server/router';
import { getState } from '../src/state/store';
import type { BookRow, BookshelfRow } from '../src/state/types';
import {
    resetDemoState,
    restoreClock,
    sendRequest,
    type ServedResponse,
} from './harness';

type LibraryRow = {
    title: string;
    shelf_rank: number;
    bookshelf_id: number | null;
};

const TORTO_ARADO = 1;
const SAPIENS = 2;
const CLEAN_CODE = 3;
const DOM_CASMURRO = 4;
const O_HOBBIT = 6;
const REFACTORING = 9;
const MEMORIAS = 10;
const FIRST_SHELF = 1;
const SECOND_SHELF = 2;
const THIRD_SHELF = 3;
const SEEDED_SHELF_COUNT = 5;
const SEEDED_SHELF_NAMES = [
    'Clássicos brasileiros',
    'Romances contemporâneos',
    'Fantasia e ficção científica',
    'Tecnologia',
    'Não ficção',
];

afterAll(() => {
    restoreClock();
});

beforeEach(() => {
    resetDemoState({ locale: 'en' });
});

function send(
    method: HttpMethod,
    url: string,
    body?: Record<string, unknown>,
): ServedResponse {
    return sendRequest({ method, url, body });
}

function isLibraryRow(value: unknown): value is LibraryRow {
    return (
        typeof value === 'object' &&
        value !== null &&
        'title' in value &&
        typeof value.title === 'string' &&
        'shelf_rank' in value &&
        typeof value.shelf_rank === 'number' &&
        'bookshelf_id' in value
    );
}

function libraryRowsOf(response: ServedResponse): LibraryRow[] {
    const books = response.page?.props.books;

    if (!Array.isArray(books) || !books.every(isLibraryRow)) {
        throw new Error('The response carries no library books.');
    }

    return books;
}

function titlesOf(response: ServedResponse): string[] {
    return libraryRowsOf(response).map((row) => row.title);
}

function requireBook(id: number): BookRow {
    const book = getState().tables.books.find((row) => row.id === id);

    if (book === undefined) {
        throw new Error(`Book ${id} is missing from the demo state.`);
    }

    return book;
}

function bookNamed(title: string): BookRow | undefined {
    return getState().tables.books.find((row) => row.title === title);
}

function shelvesNow(): BookshelfRow[] {
    return getState().tables.bookshelves;
}

function toastTitleOf(response: ServedResponse): string | undefined {
    const toast = response.page?.props.toast;

    return typeof toast === 'object' &&
        toast !== null &&
        'title' in toast &&
        typeof toast.title === 'string'
        ? toast.title
        : undefined;
}

function titlesInShelfOrder(): string[] {
    const { books } = getState().tables;

    return [...books]
        .filter((book) => book.shelf_position !== null)
        .sort(
            (left, right) =>
                (left.shelf_position ?? 0) - (right.shelf_position ?? 0),
        )
        .map((book) => book.title);
}

describe('library filters', () => {
    it('keeps the books whose search text holds every term, ignoring case and accents', () => {
        expect(
            titlesOf(
                send(
                    'GET',
                    `/library?q=${encodeURIComponent('  MACHADO   casmurro ')}`,
                ),
            ),
        ).toEqual(['Dom Casmurro']);
        expect(
            titlesOf(
                send('GET', `/library?q=${encodeURIComponent('machado')}`),
            ),
        ).toEqual(['Memórias Póstumas de Brás Cubas', 'Dom Casmurro']);
        expect(
            titlesOf(
                send('GET', `/library?q=${encodeURIComponent('Lispéctor')}`),
            ),
        ).toEqual(['A Hora da Estrela']);
    });

    it('treats the wildcard characters of a search term as wildcards', () => {
        expect(
            titlesOf(
                send('GET', `/library?q=${encodeURIComponent('torto_arad%')}`),
            ),
        ).toEqual(['Torto Arado']);
    });

    it('filters by genre exactly', () => {
        const response = send(
            'GET',
            `/library?genre=${encodeURIComponent('Tecnologia')}`,
        );

        expect(response.page?.props.filters).toMatchObject({
            genre: 'Tecnologia',
        });
        expect(titlesOf(response)).toEqual(['Refactoring', 'Clean Code']);
        expect(
            titlesOf(
                send(
                    'GET',
                    `/library?genre=${encodeURIComponent('tecnologia')}`,
                ),
            ),
        ).toEqual([]);
    });

    it('filters by the shelf of the most recent reading and ignores an unknown shelf', () => {
        const read = titlesOf(send('GET', '/library?shelf=read'));

        expect(read).toEqual([
            'O Alquimista',
            'Histórias Extraordinárias',
            'O Hobbit',
            'Pequeno Manual Antirracista',
            'Dom Casmurro',
            'Clean Code',
            'Sapiens',
            'Torto Arado',
        ]);

        const unknown = send('GET', '/library?shelf=lost');

        expect(unknown.page?.props.filters).toMatchObject({ shelf: null });
        expect(titlesOf(unknown)).toHaveLength(getState().tables.books.length);
    });

    it('ranks every book in the full line, even when the list is filtered', () => {
        send('PATCH', `/library/${CLEAN_CODE}/position`, {
            before_book_id: DOM_CASMURRO,
            bookshelf_id: null,
        });

        const rows = libraryRowsOf(
            send('GET', `/library?genre=${encodeURIComponent('Tecnologia')}`),
        );

        expect(rows.find((row) => row.title === 'Clean Code')?.shelf_rank).toBe(
            0,
        );
        expect(
            rows.find((row) => row.title === 'Refactoring')?.shelf_rank,
        ).toBe(11);
    });
});

describe('seeded bookcase', () => {
    it('starts with the five named shelves and puts every seeded book on one', () => {
        expect(shelvesNow().map((shelf) => shelf.name)).toEqual(
            SEEDED_SHELF_NAMES,
        );
        expect(
            getState()
                .tables.books.filter((book) => book.bookshelf_id === null)
                .map((book) => book.title),
        ).toEqual([]);
    });

    it('puts Histórias Extraordinárias on the fantasy shelf and Ensaio sobre a cegueira on the contemporary one', () => {
        expect(bookNamed('Histórias Extraordinárias')?.bookshelf_id).toBe(
            THIRD_SHELF,
        );
        expect(bookNamed('Ensaio sobre a cegueira')?.bookshelf_id).toBe(
            SECOND_SHELF,
        );
    });
});

describe('bookshelf writes', () => {
    it('adds a free shelf with a trimmed name at the end, and refuses a blank name', () => {
        send('POST', '/bookshelves', { name: '  Favoritos ' });
        send('POST', '/bookshelves', { name: '   ' });

        expect(shelvesNow().at(-1)).toMatchObject({
            name: 'Favoritos',
            position: SEEDED_SHELF_COUNT,
        });
        expect(shelvesNow()).toHaveLength(SEEDED_SHELF_COUNT + 1);
    });

    it('renames a shelf', () => {
        const response = send('PATCH', `/bookshelves/${SECOND_SHELF}`, {
            name: 'Preferidos',
        });

        expect(response.status).toBe(200);
        expect(
            shelvesNow().find((shelf) => shelf.id === SECOND_SHELF),
        ).toMatchObject({ name: 'Preferidos' });
    });

    it('answers 404 when the shelf to rename does not exist', () => {
        expect(send('PATCH', '/bookshelves/99', { name: 'Nope' }).status).toBe(
            404,
        );
    });

    it('removes a shelf and leaves its books on no shelf', () => {
        send('PATCH', `/library/${TORTO_ARADO}/position`, {
            before_book_id: null,
            bookshelf_id: FIRST_SHELF,
        });
        expect(requireBook(TORTO_ARADO).bookshelf_id).toBe(FIRST_SHELF);

        const response = send('DELETE', `/bookshelves/${FIRST_SHELF}`);

        expect(toastTitleOf(response)).toBe('Shelf deleted');
        expect(shelvesNow().some((shelf) => shelf.id === FIRST_SHELF)).toBe(
            false,
        );
        expect(requireBook(TORTO_ARADO).bookshelf_id).toBeNull();
    });
});

describe('moving books', () => {
    it('drops a book right before the target', () => {
        send('PATCH', `/library/${TORTO_ARADO}/position`, {
            before_book_id: SAPIENS,
            bookshelf_id: null,
        });

        expect(titlesInShelfOrder().slice(10, 13)).toEqual([
            'Refactoring',
            'Torto Arado',
            'Sapiens',
        ]);
    });

    it('drops a book at the end when there is no target', () => {
        send('PATCH', `/library/${DOM_CASMURRO}/position`, {
            before_book_id: null,
            bookshelf_id: null,
        });

        expect(titlesInShelfOrder().at(-1)).toBe('Dom Casmurro');
        expect(titlesInShelfOrder()).toHaveLength(
            getState().tables.books.length,
        );
    });

    it('changes nothing when a book is dropped on itself', () => {
        const before = requireBook(TORTO_ARADO).shelf_position;

        send('PATCH', `/library/${TORTO_ARADO}/position`, {
            before_book_id: TORTO_ARADO,
            bookshelf_id: null,
        });

        expect(requireBook(TORTO_ARADO).shelf_position).toBe(before);
    });

    it('moves a book onto a shelf at the end of the line', () => {
        send('PATCH', `/library/${O_HOBBIT}/position`, {
            before_book_id: null,
            bookshelf_id: SECOND_SHELF,
        });

        expect(requireBook(O_HOBBIT).bookshelf_id).toBe(SECOND_SHELF);
        expect(titlesInShelfOrder().at(-1)).toBe('O Hobbit');
    });

    it('takes a book off its shelf when the request sends a null shelf', () => {
        send('PATCH', `/library/${O_HOBBIT}/position`, {
            before_book_id: null,
            bookshelf_id: FIRST_SHELF,
        });

        send('PATCH', `/library/${O_HOBBIT}/position`, {
            before_book_id: null,
            bookshelf_id: null,
        });
        expect(requireBook(O_HOBBIT).bookshelf_id).toBeNull();
    });

    it('ignores a move that does not send the shelf', () => {
        send('PATCH', `/library/${O_HOBBIT}/position`, {
            before_book_id: null,
            bookshelf_id: FIRST_SHELF,
        });

        send('PATCH', `/library/${O_HOBBIT}/position`, {
            before_book_id: SAPIENS,
        });

        expect(requireBook(O_HOBBIT).bookshelf_id).toBe(FIRST_SHELF);
    });

    it('leaves updated_at alone, since it versions the cover url', () => {
        const before = requireBook(TORTO_ARADO).updated_at;

        send('PATCH', `/library/${TORTO_ARADO}/position`, {
            before_book_id: null,
            bookshelf_id: null,
        });

        expect(requireBook(TORTO_ARADO).updated_at).toBe(before);
    });

    it('ignores a move to a book that does not exist', () => {
        const before = requireBook(TORTO_ARADO).shelf_position;

        send('PATCH', `/library/${TORTO_ARADO}/position`, {
            before_book_id: 999,
            bookshelf_id: null,
        });

        expect(requireBook(TORTO_ARADO).shelf_position).toBe(before);
    });
});

describe('book posture', () => {
    it('lays a book down and stands it up again', () => {
        send('PATCH', `/library/${MEMORIAS}/posture`, { is_lying_down: true });
        expect(requireBook(MEMORIAS).is_lying_down).toBe(1);

        send('PATCH', `/library/${MEMORIAS}/posture`, { is_lying_down: false });
        expect(requireBook(MEMORIAS).is_lying_down).toBe(0);
    });

    it('keeps the cover version when a book is laid down', () => {
        const before = requireBook(MEMORIAS).updated_at;

        send('PATCH', `/library/${MEMORIAS}/posture`, { is_lying_down: true });

        expect(requireBook(MEMORIAS).updated_at).toBe(before);
    });

    it('ignores a value that is not a boolean', () => {
        send('PATCH', `/library/${MEMORIAS}/posture`, {
            is_lying_down: 'maybe',
        });

        expect(requireBook(MEMORIAS).is_lying_down).toBe(0);
    });
});

describe('library listing of the bookcase', () => {
    it('sends each book the shelf it sits on, and the shelves in order', () => {
        send('PATCH', `/library/${REFACTORING}/position`, {
            before_book_id: null,
            bookshelf_id: SECOND_SHELF,
        });

        const response = send('GET', '/library');
        const rows = libraryRowsOf(response);

        expect(
            rows.find((row) => row.title === 'Refactoring')?.bookshelf_id,
        ).toBe(SECOND_SHELF);
        expect(
            rows.find((row) => row.title === 'Histórias Extraordinárias')
                ?.bookshelf_id,
        ).toBe(THIRD_SHELF);
        expect(response.page?.props.bookcase).toEqual(
            shelvesNow().map((shelf) => ({ id: shelf.id, name: shelf.name })),
        );
    });
});

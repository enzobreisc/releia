import { afterAll, beforeEach, describe, expect, it } from 'vite-plus/test';
import { resetDemoState, restoreClock, sendRequest } from './harness';

type FoundBook = { id: number; title: string; authors: string; url: string };
type FoundAuthor = { name: string; books_count: number; url: string };
type SearchBody = { books: FoundBook[]; authors: FoundAuthor[] };

const DOM_CASMURRO = 4;
const MEMORIAS = 10;
const TOO_LONG_QUERY = 'a'.repeat(101);

afterAll(() => {
    restoreClock();
});

beforeEach(() => {
    resetDemoState({ locale: 'en' });
});

function search(query: string): { status: number; body: SearchBody } {
    const response = sendRequest({
        url: `/search?q=${encodeURIComponent(query)}`,
    });

    return { status: response.status, body: JSON.parse(response.body) };
}

describe('GET /search', () => {
    it('finds books regardless of accents and case', () => {
        const { status, body } = search('MEMORIAS postumas');

        expect(status).toBe(200);
        expect(body.books.map((book) => book.id)).toEqual([MEMORIAS]);
        expect(body.books[0]?.url).toBe(`/library/${MEMORIAS}`);
    });

    it('finds the author and counts their books', () => {
        const { body } = search('machado');

        expect(body.authors).toHaveLength(1);
        expect(body.authors[0]).toMatchObject({
            name: 'Machado de Assis',
            books_count: 2,
        });
        expect(body.authors[0]?.url).toMatch(/^\/authors\/\d+$/);
        expect(body.books.map((book) => book.id)).toEqual([
            DOM_CASMURRO,
            MEMORIAS,
        ]);
    });

    it('describes each book with its shelf', () => {
        const { body } = search('dom casmurro');

        expect(body.books[0]).toMatchObject({
            title: 'Dom Casmurro',
            authors: 'Machado de Assis',
        });
    });

    it('returns nothing for a query shorter than two characters', () => {
        expect(search('a').body).toEqual({ books: [], authors: [] });
        expect(search('   ').body).toEqual({ books: [], authors: [] });
    });

    it('returns nothing when no book or author matches', () => {
        expect(search('zzzz').body).toEqual({ books: [], authors: [] });
    });

    it('rejects a query longer than the limit', () => {
        expect(search(TOO_LONG_QUERY).status).toBe(422);
    });
});

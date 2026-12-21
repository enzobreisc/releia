import type { AuthorRow, BookRow } from '../state/types';
import { compareAsciiNoCase } from '../support/collections';
import { normalizeSearch } from '../support/names';
import { authorsWithBooks, booksOfAuthor } from './authors';
import { matchesEveryTerm } from './library';
import type { ReadModel } from './read-model';

export const MIN_SEARCH_LENGTH = 2;
export const MAX_SEARCH_LENGTH = 100;
const BOOK_LIMIT = 6;
const AUTHOR_LIMIT = 4;

export type FoundAuthor = { author: AuthorRow; booksCount: number };

export type LibrarySearchResults = {
    books: BookRow[];
    authors: FoundAuthor[];
};

/** LibrarySearch::search: the library page's matching rules, a few results per kind. */
export function searchLibrary(
    model: ReadModel,
    query: string,
): LibrarySearchResults {
    const terms = normalizeSearch(query)
        .split(' ')
        .filter((term) => term !== '');

    if (terms.join(' ').length < MIN_SEARCH_LENGTH) {
        return { books: [], authors: [] };
    }

    return {
        books: booksMatching(model, query),
        authors: authorsMatching(model, terms),
    };
}

function booksMatching(model: ReadModel, query: string): BookRow[] {
    return model.state.tables.books
        .filter((book) => matchesEveryTerm(book, query))
        .sort(
            (left, right) =>
                compareAsciiNoCase(left.title, right.title) ||
                left.id - right.id,
        )
        .slice(0, BOOK_LIMIT);
}

function authorsMatching(
    model: ReadModel,
    terms: readonly string[],
): FoundAuthor[] {
    return authorsWithBooks(model)
        .filter((author) => {
            const name = normalizeSearch(author.name);

            return terms.every((term) => name.includes(term));
        })
        .slice(0, AUTHOR_LIMIT)
        .map((author) => ({
            author,
            booksCount: booksOfAuthor(model, author.id).length,
        }));
}

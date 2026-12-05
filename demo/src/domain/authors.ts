import type { AuthorRow, BookRow, ReadingRow } from '../state/types';
import { asciiLowerCase, compareText } from '../support/collections';
import { phpRound } from '../support/php-round';
import { currentReadingOf } from './books';
import type { ReadModel } from './read-model';

const RATING_DECIMALS = 1;
const CHIP_PRIORITY: ReadingRow['status'][] = [
    'reading',
    'abandoned',
    'want_to_read',
];

export type ReadingSummary = {
    read: number;
    pagesRead: number;
    averageRating: number | null;
    lastFinished: BookRow | null;
    chipStatus: ReadingRow['status'] | null;
};

function uniqueById(books: readonly BookRow[]): BookRow[] {
    return [...new Map(books.map((book) => [book.id, book])).values()];
}

export function authorOf(model: ReadModel, authorId: number): AuthorRow | null {
    return (
        model.state.tables.authors.find((author) => author.id === authorId) ??
        null
    );
}

export function booksOfAuthor(model: ReadModel, authorId: number): BookRow[] {
    return model.state.tables.author_book
        .filter((link) => link.author_id === authorId)
        .flatMap((link) => {
            const book = model.bookById.get(link.book_id);

            return book === undefined ? [] : [book];
        })
        .sort((left, right) => left.id - right.id);
}

export function isReadBook(model: ReadModel, book: BookRow): boolean {
    return currentReadingOf(model, book.id)?.status === 'read';
}

/** Authors with at least one book, by name. */
export function authorsWithBooks(model: ReadModel): AuthorRow[] {
    return model.state.tables.authors
        .filter((author) => booksOfAuthor(model, author.id).length > 0)
        .sort((left, right) =>
            compareText(asciiLowerCase(left.name), asciiLowerCase(right.name)),
        );
}

/** Ratings count when they are not zero, as the PHP collection filter drops falsy values. */
function averageRatingOf(
    model: ReadModel,
    books: readonly BookRow[],
): number | null {
    const ratings = books.flatMap((book) => {
        const rating = currentReadingOf(model, book.id)?.rating;

        return rating ? [rating] : [];
    });

    if (ratings.length === 0) {
        return null;
    }

    const total = ratings.reduce((sum, rating) => sum + rating, 0);

    return phpRound(total / ratings.length, RATING_DECIMALS);
}

function finishedOn(model: ReadModel, book: BookRow): string {
    return currentReadingOf(model, book.id)?.finished_at ?? '';
}

function readingIdOf(model: ReadModel, book: BookRow): number {
    return currentReadingOf(model, book.id)?.id ?? 0;
}

/** The book whose current reading finished last; ties go to the newer reading. */
function lastFinishedBook(
    model: ReadModel,
    books: readonly BookRow[],
): BookRow | null {
    const [latest] = [...books].sort(
        (left, right) =>
            compareText(finishedOn(model, right), finishedOn(model, left)) ||
            readingIdOf(model, right) - readingIdOf(model, left),
    );

    return latest ?? null;
}

/** Owned books: read ones first, then by title. */
export function shelfOrder(
    model: ReadModel,
    left: BookRow,
    right: BookRow,
): number {
    return (
        Number(isReadBook(model, right)) - Number(isReadBook(model, left)) ||
        compareText(left.title, right.title)
    );
}

/** AuthorReadingSummary: each book is judged by its current reading. */
export function readingSummaryOf(
    model: ReadModel,
    books: readonly BookRow[],
): ReadingSummary {
    const readBooks = books.filter((book) => isReadBook(model, book));
    const statuses = books.map(
        (book) => currentReadingOf(model, book.id)?.status,
    );

    return {
        read: readBooks.length,
        pagesRead: readBooks.reduce(
            (total, book) => total + (book.pages ?? 0),
            0,
        ),
        averageRating: averageRatingOf(model, readBooks),
        lastFinished: lastFinishedBook(model, readBooks),
        chipStatus:
            readBooks.length > 0
                ? null
                : (CHIP_PRIORITY.find((status) => statuses.includes(status)) ??
                  null),
    };
}

/** The author's own id, plus every record that shares one of its Open Library keys. */
function sameAuthorIds(model: ReadModel, author: AuthorRow): number[] {
    if (author.open_library_key === null) {
        return [author.id];
    }

    const keys = author.open_library_key.split(',');

    return model.state.tables.authors
        .filter(
            (other) =>
                other.id === author.id ||
                keys.some((key) =>
                    (other.open_library_key ?? '').includes(key),
                ),
        )
        .map((other) => other.id);
}

function publishedYearOrder(left: BookRow, right: BookRow): number {
    const unknownOrder =
        Number(left.published_year === null) -
        Number(right.published_year === null);

    return (
        unknownOrder ||
        (left.published_year ?? 0) - (right.published_year ?? 0) ||
        compareText(left.title, right.title)
    );
}

/** Books of every record of the author, earliest published first; unknown years last. */
export function booksOfSameAuthor(
    model: ReadModel,
    author: AuthorRow,
): BookRow[] {
    const books = uniqueById(
        sameAuthorIds(model, author).flatMap((id) => booksOfAuthor(model, id)),
    );

    return books.sort(publishedYearOrder);
}

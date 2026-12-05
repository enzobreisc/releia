import type { AuthorIndexEntry, AuthorShelfBook } from '@/types';
import { bookCoverUrl, currentReadingOf } from '../domain/books';
import { percentOf } from '../domain/progress';
import {
    authorsWithBooks,
    booksOfAuthor,
    booksOfSameAuthor,
    isReadBook,
    readingSummaryOf,
    shelfOrder,
} from '../domain/authors';
import type { AuthorRow, BookRow } from '../state/types';
import type { ReadModel } from '../domain/read-model';
import { readingStatusLabel } from '../support/labels';
import { nullableDayOf } from '../support/day';

type AuthorsIndexProps = {
    authors: AuthorIndexEntry[];
    authors_with_read_books: number;
};

type AuthorPageProps = {
    author: { id: number; name: string; photo_url: string | null };
    summary: {
        read: number;
        pages_read: number;
        average_rating: number | null;
    };
    books: AuthorShelfBook[];
};

function indexEntry(model: ReadModel, author: AuthorRow): AuthorIndexEntry {
    const books = booksOfAuthor(model, author.id);
    const summary = readingSummaryOf(model, books);
    const lastFinished = summary.lastFinished;

    return {
        id: author.id,
        name: author.name,
        owned: books.length,
        read: summary.read,
        pages_read: summary.pagesRead,
        average_rating: summary.averageRating,
        last_finished_title: lastFinished?.title ?? null,
        last_finished_on:
            lastFinished === null
                ? null
                : nullableDayOf(
                      currentReadingOf(model, lastFinished.id)?.finished_at ??
                          null,
                  ),
        status: summary.chipStatus,
        books: [...books]
            .sort((left, right) => shelfOrder(model, left, right))
            .map((book) => ({
                id: book.id,
                title: book.title,
                cover_url: bookCoverUrl(book),
                is_read: isReadBook(model, book),
            })),
    };
}

/** AuthorIndex::build: every author with books, with the reading summary of each. */
export function authorsIndexProps(model: ReadModel): AuthorsIndexProps {
    const authors = authorsWithBooks(model).map((author) =>
        indexEntry(model, author),
    );

    return {
        authors,
        authors_with_read_books: authors.filter((entry) => entry.read > 0)
            .length,
    };
}

/** BookPresenter::authorShelf: the fields the author page needs for one book. */
function authorShelfBook(model: ReadModel, book: BookRow): AuthorShelfBook {
    const reading = currentReadingOf(model, book.id);

    return {
        id: book.id,
        title: book.title,
        cover_url: bookCoverUrl(book),
        status: reading?.status ?? null,
        status_label:
            reading === null
                ? null
                : readingStatusLabel(model.locale, reading.status),
        rating: reading?.rating ?? null,
        pages: book.pages,
        published_year: book.published_year,
        current_page: reading?.current_page ?? 0,
        percent:
            reading === null
                ? null
                : percentOf(reading.current_page, book.pages),
        started_at: nullableDayOf(reading?.started_at ?? null),
        finished_at: nullableDayOf(reading?.finished_at ?? null),
    };
}

/** AuthorController::show, without the works, which the page asks for separately. */
export function authorPageProps(
    model: ReadModel,
    author: AuthorRow,
): AuthorPageProps {
    const books = booksOfSameAuthor(model, author);
    const summary = readingSummaryOf(model, books);

    return {
        author: {
            id: author.id,
            name: author.name,
            photo_url: author.photo_url,
        },
        summary: {
            read: summary.read,
            pages_read: summary.pagesRead,
            average_rating: summary.averageRating,
        },
        books: books.map((book) => authorShelfBook(model, book)),
    };
}

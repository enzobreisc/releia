import type { SearchAuthor, SearchBook } from '@/types';
import { authorNamesOf, bookCoverUrl, currentReadingOf } from '../domain/books';
import type { FoundAuthor } from '../domain/library-search';
import type { ReadModel } from '../domain/read-model';
import type { BookRow } from '../state/types';
import { readingStatusLabel } from '../support/labels';

/** SearchPresenter::book */
export function searchBook(model: ReadModel, book: BookRow): SearchBook {
    const reading = currentReadingOf(model, book.id);

    return {
        id: book.id,
        title: book.title,
        authors: authorNamesOf(model, book.id),
        cover_url: bookCoverUrl(book),
        status_label:
            reading === null
                ? null
                : readingStatusLabel(model.locale, reading.status),
        url: `/library/${book.id}`,
    };
}

/** SearchPresenter::author */
export function searchAuthor({
    author,
    booksCount,
}: FoundAuthor): SearchAuthor {
    return {
        id: author.id,
        name: author.name,
        books_count: booksCount,
        url: `/authors/${author.id}`,
    };
}

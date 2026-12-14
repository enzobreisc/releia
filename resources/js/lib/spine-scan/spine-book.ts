import { spineSize } from '@/lib/shelf/spine-size';
import type { BookDetail, SpineBook } from '@/types';

/** The book page has no shelf fields, so the spine preview falls back to upright defaults. */
export function spineBookOf(book: BookDetail): SpineBook {
    const firstAuthor = book.author_links[0]?.name ?? null;

    return {
        id: book.id,
        title: book.title,
        authors: book.authors,
        cover_url: book.cover_url,
        status: book.reading?.status ?? null,
        status_label: null,
        rating: book.reading?.rating ?? null,
        queue_position: null,
        readings_count: book.readings_count,
        author: firstAuthor,
        author_surname: firstAuthor?.split(' ').at(-1) ?? '',
        publisher: book.publisher,
        publisher_key: '',
        pages: book.pages,
        is_lying_down: false,
        spine_color: null,
        spine_url: book.spine_url,
        spine_ratio: book.spine_ratio,
    };
}

/** Width over height of the book standing upright, as its spine is drawn. */
export function standingRatio(book: SpineBook): number {
    const size = spineSize({ ...book, is_lying_down: false }, 1);

    return size.width / size.height;
}

import { hash } from './hash';
import { identityFor } from './publisher-identity';
import type { SpineBook } from '@/types';

/** A book's thickness follows its pages and its height follows the publisher's format, both exaggerated so a spine stays readable. */
const PIXELS_PER_CM = 14;
const BASE_WIDTH = 36;
const PIXELS_PER_PAGE = 0.08;
const MIN_WIDTH = 46;
const PHOTO_MIN_WIDTH = 24;
const MAX_WIDTH = 110;
const DEFAULT_PAGES = 280;
const TALLEST_BOOK_CM = 23.5;
/** Books of unknown publishers differ by this much around the default height, so a shelf is not a ruler. */
const UNKNOWN_HEIGHT_STEP_CM = 0.5;
const UNKNOWN_HEIGHT_STEPS = 3;

export const SHELF_BOOK_MAX_HEIGHT = Math.ceil(TALLEST_BOOK_CM * PIXELS_PER_CM);

export type SpineSize = { width: number; height: number };

function heightCm(book: SpineBook): number {
    if (book.publisher_key !== '') {
        return identityFor(book.publisher_key).heightCm;
    }

    const variation = (hash(String(book.id)) % UNKNOWN_HEIGHT_STEPS) - 1;

    return identityFor('').heightCm + variation * UNKNOWN_HEIGHT_STEP_CM;
}

/** A photographed spine keeps the photo's proportions, so its thickness follows the photo instead of the pages. */
function thicknessOf(book: SpineBook, height: number): number {
    if (book.spine_url !== null && book.spine_ratio !== null) {
        return Math.min(
            MAX_WIDTH,
            Math.max(PHOTO_MIN_WIDTH, Math.round(height * book.spine_ratio)),
        );
    }

    const pages = book.pages ?? DEFAULT_PAGES;
    const width = BASE_WIDTH + pages * PIXELS_PER_PAGE;

    return Math.min(MAX_WIDTH, Math.max(MIN_WIDTH, width));
}

export function spineSize(book: SpineBook, scale: number): SpineSize {
    const height = heightCm(book) * PIXELS_PER_CM;
    const thickness = thicknessOf(book, height);

    return book.is_lying_down
        ? {
              width: Math.round(height * scale),
              height: Math.round(thickness * scale),
          }
        : {
              width: Math.round(thickness * scale),
              height: Math.round(height * scale),
          };
}

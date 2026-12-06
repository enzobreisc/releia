import type { BookRow } from '../state/types';
import { intValue } from '../support/php-cast';
import { bookOf } from './books';
import { readerName } from './profile';
import type { ReadModel } from './read-model';
import { readSetting } from './settings';

export const PINS_SETTING = 'pinned_books';
export const READER_SETTING = 'reader';
export const MAX_PINS = 6;

export type ReaderDetails = { name: string | null; bio: string | null };

/** ProfileService::reader: name and bio, each null until saved. */
export function readerDetails(model: ReadModel): ReaderDetails {
    const stored = readSetting(model, READER_SETTING);
    const bio =
        typeof stored === 'object' && stored !== null
            ? (stored as Record<string, unknown>).bio
            : null;

    return {
        name: readerName(model),
        bio: typeof bio === 'string' ? bio : null,
    };
}

/** Pinned ids in pin order; ids of books that no longer exist are dropped. */
export function pinnedIds(model: ReadModel): number[] {
    const stored = readSetting(model, PINS_SETTING);

    if (!Array.isArray(stored)) {
        return [];
    }

    return (stored as unknown[])
        .map(intValue)
        .filter((id) => model.bookById.has(id));
}

export function pinnedBooks(model: ReadModel): BookRow[] {
    return pinnedIds(model).map((id) => bookOf(model, id));
}

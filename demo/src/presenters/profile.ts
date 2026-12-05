import type { BookCard } from '@/types';
import { goalsOf, type GoalInput } from '../domain/goals';
import {
    type ActivityEvent,
    MAX_PINS,
    pinnedBooks,
    pinnedIds,
    readerDetails,
    type ReaderDetails,
    recentActivity,
} from '../domain/profile-reads';
import type { ReadModel } from '../domain/read-model';
import { firstActivityDay, historyPeriod } from '../domain/stats-period';
import { compareText } from '../support/collections';
import { LOCALE_NAMES } from '../shell/constants';
import { bookCard } from './books';

const MONTH_KEY_LENGTH = 7;

/**
 * The export was recorded with a Google Books key in the environment and none saved. The
 * demo has no key form, so the page shows that same setup.
 */
const GOOGLE_BOOKS_KEY_STATE = {
    saved_ending: null,
    has_environment_key: true,
};

type ProfileProps = {
    reader: ReaderDetails;
    locales: { value: string; label: string }[];
    google_books_key: {
        saved_ending: string | null;
        has_environment_key: boolean;
    };
    since: string;
    goals: GoalInput;
    pinned: (BookCard & { genre: string | null })[];
    pin_options: { id: number; title: string }[];
    pin_limit: number;
    activity: ActivityEvent[];
};

function localeOptions(): { value: string; label: string }[] {
    return Object.entries(LOCALE_NAMES).map(([value, label]) => ({
        value,
        label,
    }));
}

function asciiLowercase(text: string): string {
    return text.replace(/[A-Z]/g, (letter) => letter.toLowerCase());
}

/** Books that can still be pinned, by title ignoring ASCII case (SQLite NOCASE). */
function pinOptions(model: ReadModel): { id: number; title: string }[] {
    const pinned = new Set(pinnedIds(model));

    return model.state.tables.books
        .filter((book) => !pinned.has(book.id))
        .sort(
            (left, right) =>
                compareText(
                    asciiLowercase(left.title),
                    asciiLowercase(right.title),
                ) || left.id - right.id,
        )
        .map(({ id, title }) => ({ id, title }));
}

export function profileProps(model: ReadModel): ProfileProps {
    const history = historyPeriod(firstActivityDay(model), model.today);

    return {
        reader: readerDetails(model),
        locales: localeOptions(),
        google_books_key: GOOGLE_BOOKS_KEY_STATE,
        since: history.start.slice(0, MONTH_KEY_LENGTH),
        goals: goalsOf(model),
        pinned: pinnedBooks(model).map((book) => ({
            ...bookCard(model, book),
            genre: book.genre,
        })),
        pin_options: pinOptions(model),
        pin_limit: MAX_PINS,
        activity: recentActivity(model),
    };
}

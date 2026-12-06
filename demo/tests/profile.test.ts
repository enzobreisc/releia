import { afterAll, beforeEach, describe, expect, it } from 'vite-plus/test';
import type { Toast } from '@/types';
import { getState } from '../src/state/store';
import {
    type ServedResponse,
    resetDemoState,
    restoreClock,
    sendRequest,
} from './harness';

const PINS_KEY = 'pinned_books';
const READER_KEY = 'reader';
const PROFILE_PATH = '/profile';

afterAll(() => {
    restoreClock();
});

beforeEach(() => {
    resetDemoState({ locale: 'en' });
});

function settingOf(key: string): string | null {
    return (
        getState().tables.settings.find((row) => row.key === key)?.value ?? null
    );
}

function toastOf(response: ServedResponse): Toast | null {
    return (response.page?.props.toast ?? null) as Toast | null;
}

/** A mutation sent from the profile page, as the browser sends it. */
function act(
    request: Omit<Parameters<typeof sendRequest>[0], 'currentPath'>,
): ServedResponse {
    return sendRequest({ ...request, currentPath: PROFILE_PATH });
}

type ProfileProps = {
    years: number[];
    year: number;
    calendar: { date: string }[];
    pinned: { title: string }[];
    pin_options: { id: number }[];
};

function profileProps(year?: string): ProfileProps {
    const url = year === undefined ? '/profile' : `/profile?year=${year}`;

    return (sendRequest({ url }).page?.props ?? {}) as ProfileProps;
}

function pinnedTitles(): string[] {
    return profileProps().pinned.map((book) => book.title);
}

describe('profile update', () => {
    it('stores the trimmed name and bio, and blank text as null', () => {
        const response = act({
            method: 'PUT',
            url: '/profile',
            body: { name: '  Ana  ', bio: '   ' },
        });

        expect(settingOf(READER_KEY)).toBe('{"name":"Ana","bio":null}');
        expect(toastOf(response)?.title).toBe('Profile saved');
    });

    it('leaves the goals and the language to the settings page', () => {
        const goalBefore = settingOf('yearly_goal');

        const response = act({
            method: 'PUT',
            url: '/profile',
            body: { name: 'Ana', yearly_goal: '30', locale: 'pt_BR' },
        });

        expect(settingOf('yearly_goal')).toBe(goalBefore);
        expect(toastOf(response)?.title).toBe('Profile saved');
    });

    it('keeps the saved profile when the name is longer than 60 characters', () => {
        const before = settingOf(READER_KEY);

        const response = act({
            method: 'PUT',
            url: '/profile',
            body: { name: 'x'.repeat(61) },
        });

        expect(response.status).toBe(200);
        expect(settingOf(READER_KEY)).toBe(before);
        expect(toastOf(response)).toBeNull();
    });
});

describe('profile pins', () => {
    it('pins a book at the end of the pinned list and hides it from the options', () => {
        const response = act({
            method: 'POST',
            url: '/profile/pins',
            body: { book_id: 13 },
        });

        expect(settingOf(PINS_KEY)).toBe('[1,5,6,13]');
        expect(toastOf(response)?.title).toBe('Pinned to profile');
        expect(toastOf(response)?.sub).toBe('A Hora da Estrela');
        expect(pinnedTitles().at(-1)).toBe('A Hora da Estrela');

        expect(
            profileProps().pin_options.some((option) => option.id === 13),
        ).toBe(false);
    });

    it('refuses a seventh pin with the limit message', () => {
        for (const bookId of [13, 3, 4]) {
            act({
                method: 'POST',
                url: '/profile/pins',
                body: { book_id: bookId },
            });
        }
        const before = settingOf(PINS_KEY);

        const response = act({
            method: 'POST',
            url: '/profile/pins',
            body: { book_id: 2 },
        });

        expect(settingOf(PINS_KEY)).toBe(before);
        expect(toastOf(response)).toBeNull();
        expect(response.page?.props.errors).toEqual({
            book_id: 'You can pin up to 6 books.',
        });
    });

    it('unpins a book, keeps the others in pin order and offers an undo', () => {
        const response = act({ method: 'DELETE', url: '/profile/pins/5' });

        expect(settingOf(PINS_KEY)).toBe('[1,6]');
        expect(toastOf(response)?.title).toBe('Unpinned');
        expect(toastOf(response)?.sub).toBe('Pequeno Manual Antirracista');
        expect(toastOf(response)?.undo).toEqual(expect.any(String));
    });

    it('answers 404 when the book to unpin does not exist', () => {
        const response = act({ method: 'DELETE', url: '/profile/pins/999' });

        expect(response.status).toBe(404);
        expect(settingOf(PINS_KEY)).toBe('[1,5,6]');
    });
});

describe('profile year', () => {
    it('lists the years with activity, newest first, and selects the requested one', () => {
        const years = profileProps().years;
        const oldest = years.at(-1);

        expect(years[0]).toBe(new Date().getFullYear());
        expect(profileProps(String(oldest)).year).toBe(oldest);
    });

    it('falls back to the current year when the requested year has no activity', () => {
        expect(profileProps('1999').year).toBe(new Date().getFullYear());
    });

    it('draws the calendar of the selected year', () => {
        const oldest = profileProps().years.at(-1);
        const { calendar } = profileProps(String(oldest));

        expect(calendar[0]).toMatchObject({ date: `${oldest}-01-01` });
        expect(calendar.at(-1)).toMatchObject({ date: `${oldest}-12-31` });
    });
});

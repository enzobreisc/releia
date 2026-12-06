const SECONDS_PER_MINUTE = 60;
const MINUTES_PER_HOUR = 60;

export const PAGE_BUMPS = [10, 25, 50];

export const MIN_SESSION_MINUTES = 1;
export const MAX_SESSION_MINUTES = 1440;

const twoDigits = (value: number) => String(value).padStart(2, '0');

/** Moves the page forward by `pages`, never past the last page when the total is known. */
export function bumpPage(
    fromPage: number,
    pages: number,
    totalPages: number | null,
): number {
    const next = fromPage + pages;

    return totalPages === null ? next : Math.min(totalPages, next);
}

/** "23:41" and, past the first hour, "1:02:09". */
export function formatStopwatch(totalSeconds: number): string {
    const hours = Math.floor(totalSeconds / (SECONDS_PER_MINUTE * 60));
    const minutes = Math.floor(totalSeconds / SECONDS_PER_MINUTE) % 60;
    const seconds = totalSeconds % SECONDS_PER_MINUTE;
    const clock = `${twoDigits(minutes)}:${twoDigits(seconds)}`;

    return hours > 0 ? `${hours}:${clock}` : clock;
}

/** A session is at least one minute, so a just-started timer still saves. */
export function sessionMinutes(totalSeconds: number): number {
    return Math.max(
        MIN_SESSION_MINUTES,
        Math.round(totalSeconds / SECONDS_PER_MINUTE),
    );
}

export function minutesToRead(pagesLeft: number, pagesPerHour: number): number {
    return Math.ceil((pagesLeft / pagesPerHour) * MINUTES_PER_HOUR);
}

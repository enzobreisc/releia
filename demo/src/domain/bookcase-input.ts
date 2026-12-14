const NAME_MAX_LENGTH = 60;
const BOOKSHELF_KEY = 'bookshelf_id';
const INTEGER_TEXT = /^[+-]?\d+$/;
const LYING_DOWN_VALUES: readonly unknown[] = [true, 1, '1'];
const STANDING_VALUES: readonly unknown[] = [false, 0, '0'];

export type MoveInput = {
    beforeBookId: number | null;
    bookshelfId: number | null;
};

/** Laravel trims every string and turns an empty one into null before validation. */
function cleanText(value: unknown): string | null {
    if (typeof value !== 'string') {
        return null;
    }

    const text = value.trim();

    return text === '' ? null : text;
}

/** InputLimits::NAME: the longest name a shelf can have. */
function shelfNameOf(value: unknown): string | null {
    const name = cleanText(value);

    return name !== null && Array.from(name).length <= NAME_MAX_LENGTH
        ? name
        : null;
}

/** Laravel's integer rule. Null when the value is not a whole number. */
export function toInteger(value: unknown): number | null {
    if (typeof value === 'number') {
        return Number.isInteger(value) ? value : null;
    }

    return typeof value === 'string' && INTEGER_TEXT.test(value)
        ? Number(value)
        : null;
}

/** Undefined when the value is present but not a whole number; null when it is absent or empty. */
function optionalInteger(value: unknown): number | null | undefined {
    if (value === undefined || value === null || value === '') {
        return null;
    }

    return toInteger(value) ?? undefined;
}

export function parseShelfName(body: Record<string, unknown>): string | null {
    return shelfNameOf(body.name);
}

/**
 * MoveBookRequest. The shelf key must be sent, and an empty value means no shelf.
 * Null when a value is not a whole number or the shelf key is missing.
 */
export function parseMoveInput(
    body: Record<string, unknown>,
): MoveInput | null {
    const beforeBookId = optionalInteger(body.before_book_id);
    const bookshelfId = Object.hasOwn(body, BOOKSHELF_KEY)
        ? optionalInteger(body[BOOKSHELF_KEY])
        : undefined;

    if (beforeBookId === undefined || bookshelfId === undefined) {
        return null;
    }

    return { beforeBookId, bookshelfId };
}

/** SetBookPostureRequest: Laravel's boolean rule, which takes these spellings only. */
export function parseLyingDown(body: Record<string, unknown>): boolean | null {
    if (LYING_DOWN_VALUES.includes(body.is_lying_down)) {
        return true;
    }

    return STANDING_VALUES.includes(body.is_lying_down) ? false : null;
}

import type { Replacements, TranslationKey } from '@/lib/i18n';

/** A field the user has to fix before a save: the message is the server's wording. */
export type FieldProblem<Field extends string = string> = {
    field: Field;
    key: TranslationKey;
    params?: Replacements;
};

/** Whether typed text is a whole number in range; blank is the caller's concern. */
export function isIntegerWithin(
    input: string,
    min: number,
    max: number,
): boolean {
    const value = Number(input);

    return Number.isInteger(value) && value >= min && value <= max;
}

export type SaveStep<Problem> =
    | { kind: 'explain'; problem: Problem }
    | { kind: 'skip' }
    | { kind: 'submit' };

/**
 * Order shared by every Salvar: a problem is explained at its field, an
 * unchanged form closes quietly (or does nothing outside dialogs), the rest is sent.
 */
export function saveStep<Problem>(
    problem: Problem | null,
    isUnchanged: boolean,
): SaveStep<Problem> {
    if (problem !== null) {
        return { kind: 'explain', problem };
    }

    return isUnchanged ? { kind: 'skip' } : { kind: 'submit' };
}

import type { NamedCount } from '@/types';

export type Leadership =
    | { kind: 'none' }
    | { kind: 'leader'; leader: NamedCount; othersAllSingle: boolean }
    | { kind: 'pair'; first: NamedCount; second: NamedCount; count: number }
    | { kind: 'tied'; tiedCount: number; count: number }
    | { kind: 'allTied'; count: number };

const SINGLE_COUNT = 1;

/**
 * `entries` are the counts that compete for the lead (every genre, or the authors
 * already tied at the top); `population` is how many genres or authors the period has.
 */
export function describeLeadership(
    entries: NamedCount[],
    population: number,
): Leadership {
    if (entries.length === 0) {
        return { kind: 'none' };
    }

    const count = Math.max(...entries.map((entry) => entry.count));
    const leaders = entries.filter((entry) => entry.count === count);
    const [first, second, ...rest] = leaders;

    if (first && rest.length === 0 && !second) {
        return {
            kind: 'leader',
            leader: first,
            othersAllSingle:
                entries.every(
                    (entry) => entry === first || entry.count === SINGLE_COUNT,
                ) && entries.length > 1,
        };
    }

    if (leaders.length === population) {
        return { kind: 'allTied', count };
    }

    if (first && second && rest.length === 0) {
        return { kind: 'pair', first, second, count };
    }

    return { kind: 'tied', tiedCount: leaders.length, count };
}

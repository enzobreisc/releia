import { matchesSearch } from '@/lib/authors';
import type { QueueCandidate, QueueEntry } from '@/types/queue';

export const MAX_CANDIDATE_MATCHES = 8;

export const FIRST_INDEX = 0;

const POSITION_DIGITS = 2;

export function positionLabel(position: number): string {
    return String(position).padStart(POSITION_DIGITS, '0');
}

/** Candidates whose title or authors contain the query; the first ones when the query is blank. */
export function matchCandidates(
    candidates: QueueCandidate[],
    query: string,
): QueueCandidate[] {
    const search = query.trim();
    const matches =
        search === ''
            ? candidates
            : candidates.filter(
                  (candidate) =>
                      matchesSearch(candidate.title, search) ||
                      matchesSearch(candidate.authors, search),
              );

    return matches.slice(0, MAX_CANDIDATE_MATCHES);
}

/** Null when no entry has a page count to add up. */
export function totalPagesOf(items: QueueEntry[]): number | null {
    const pageCounts = items.flatMap((item) =>
        item.pages === null ? [] : [item.pages],
    );

    return pageCounts.length === 0
        ? null
        : pageCounts.reduce((sum, pages) => sum + pages, 0);
}

export function moveItem(
    items: QueueEntry[],
    fromIndex: number,
    toIndex: number,
): QueueEntry[] {
    const next = [...items];
    const [moved] = next.splice(fromIndex, 1);

    if (moved !== undefined) {
        next.splice(toIndex, 0, moved);
    }

    return next;
}

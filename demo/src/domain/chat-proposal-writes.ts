import { localDateTime } from '../state/dates';
import type { ChatProposalRow, DemoState } from '../state/types';
import { addToQueue, findQueueItemOfBook } from './queue-writes';

/** ChatProposalService::REASON_BOOK_MISSING: the book the proposal names is no longer in the library. */
export const BOOK_MISSING_REASON = 'book_missing';

/**
 * Puts the proposal's book in the queue, as ChatProposalService::confirm does. A proposal whose
 * book is gone is discarded with the reason it was refused for. Returns whether it was confirmed.
 */
export function confirmQueueProposal(
    state: DemoState,
    proposal: ChatProposalRow,
    now: Date,
): boolean {
    const book = state.tables.books.find((row) => row.id === proposal.book_id);

    if (book === undefined) {
        settleProposal(
            proposal,
            'discarded',
            { reason: BOOK_MISSING_REASON },
            now,
        );

        return false;
    }

    addToQueue(state, book.id, now);

    const item = findQueueItemOfBook(state, book.id);

    if (item === undefined) {
        throw new Error(`Book ${book.id} is not queued after it was added.`);
    }

    settleProposal(proposal, 'confirmed', { position: item.position }, now);

    return true;
}

export function discardProposal(proposal: ChatProposalRow, now: Date): void {
    proposal.status = 'discarded';
    proposal.updated_at = localDateTime(now);
}

function settleProposal(
    proposal: ChatProposalRow,
    status: ChatProposalRow['status'],
    result: Record<string, string | number>,
    now: Date,
): void {
    proposal.status = status;
    proposal.result = JSON.stringify(result);
    proposal.updated_at = localDateTime(now);
}

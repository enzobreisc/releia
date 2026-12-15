import { translateText, type Locale } from '@/lib/i18n';
import type { ProposalKind } from '@/types';
import {
    confirmQueueProposal,
    discardProposal,
} from '../domain/chat-proposal-writes';
import { errorToast, redirectBack, route } from '../server/router';
import type { ChatProposalRow, DemoState } from '../state/types';
import { idsFromBody, plainSuccessToast } from './route-input';

const CONFIRM_PATH = '/assistant/proposals/confirm';
const DISCARD_PATH = '/assistant/proposals/discard';
const MAX_SELECTION = 10;

/** ProposalSelectionRequest: between one and ten distinct ids. */
function selectionOf(value: unknown): number[] | null {
    const ids = idsFromBody(value);

    return ids === null || ids.length > MAX_SELECTION ? null : ids;
}

function proposalsSelectedBy(
    state: DemoState,
    ids: readonly number[],
): ChatProposalRow[] {
    return state.tables.chat_proposals
        .filter((proposal) => ids.includes(proposal.id))
        .sort((left, right) => left.id - right.id);
}

/**
 * Only queue proposals are applied: the seed creates only those, and the demo never proposes
 * anything, so the other kinds cannot be pending here.
 */
function pendingQueueProposalsOf(
    state: DemoState,
    ids: readonly number[],
): ChatProposalRow[] {
    return proposalsSelectedBy(state, ids).filter(
        (proposal) =>
            proposal.status === 'pending' && proposal.kind === 'add_to_queue',
    );
}

const SINGLE_CONFIRMED_TITLES: Partial<Record<ProposalKind, string>> = {
    add_to_queue: 'Adicionado à fila.',
    rate_book: 'Nota salva.',
    change_status: 'Status atualizado.',
    add_note: 'Nota adicionada.',
    set_goal: 'Meta atualizada.',
};

/** AssistantProposalController::confirmedTitle: a single proposal gets its own notice. */
function confirmedTitleOf(
    locale: Locale,
    confirmed: ChatProposalRow[],
): string {
    const [only] = confirmed;
    const title =
        confirmed.length === 1 && only
            ? SINGLE_CONFIRMED_TITLES[only.kind]
            : undefined;

    return translateText(locale, title ?? 'Propostas confirmadas.');
}

function confirmAll(
    state: DemoState,
    pending: readonly ChatProposalRow[],
): ChatProposalRow[] {
    const now = new Date();
    const confirmed: ChatProposalRow[] = [];

    for (const proposal of pending) {
        if (confirmQueueProposal(state, proposal, now)) {
            confirmed.push(proposal);
        }
    }

    return confirmed;
}

route('POST', CONFIRM_PATH, ({ state, body, locale }) => {
    const ids = selectionOf(body.ids);

    if (ids === null) {
        return redirectBack();
    }

    const pending = pendingQueueProposalsOf(state, ids);

    if (pending.length === 0) {
        return redirectBack();
    }

    const confirmed = confirmAll(state, pending);

    if (confirmed.length === 0) {
        return redirectBack({
            toast: errorToast(
                translateText(
                    locale,
                    'Não foi possível confirmar: o livro não existe mais.',
                ),
            ),
        });
    }

    return redirectBack({
        toast: plainSuccessToast(confirmedTitleOf(locale, confirmed)),
    });
});

route('POST', DISCARD_PATH, ({ state, body }) => {
    const ids = selectionOf(body.ids);

    if (ids === null) {
        return redirectBack();
    }

    const now = new Date();

    for (const proposal of proposalsSelectedBy(state, ids)) {
        if (proposal.status === 'pending') {
            discardProposal(proposal, now);
        }
    }

    return redirectBack();
});

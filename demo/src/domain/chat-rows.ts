import type {
    ChatConversationRow,
    ChatEntryRow,
    ChatProposalRow,
    DemoState,
} from '../state/types';
import { isRecord } from '../support/json-fields';

function parsedJsonOf(value: string | null): unknown {
    return value === null ? null : (JSON.parse(value) as unknown);
}

/** An answer is an assistant entry with text and no tool calls, as ChatPresenter::isFinalAnswer reads it. */
export function isFinalAnswer(entry: ChatEntryRow): boolean {
    const calls = parsedJsonOf(entry.tool_calls);

    return (
        entry.role === 'assistant' &&
        entry.content !== '' &&
        !(Array.isArray(calls) && calls.length > 0)
    );
}

/** The position a confirmed queue proposal stored, e.g. {"position":4}. */
export function confirmedPositionOf(proposal: ChatProposalRow): number | null {
    const result = parsedJsonOf(proposal.result);

    return isRecord(result) && typeof result.position === 'number'
        ? result.position
        : null;
}

export function entriesOf(
    state: DemoState,
    conversationId: number,
): ChatEntryRow[] {
    return state.tables.chat_entries
        .filter((entry) => entry.chat_conversation_id === conversationId)
        .sort((left, right) => left.id - right.id);
}

export function proposalsOf(
    state: DemoState,
    conversationId: number,
): ChatProposalRow[] {
    return state.tables.chat_proposals
        .filter((proposal) => proposal.chat_conversation_id === conversationId)
        .sort((left, right) => left.id - right.id);
}

/** Most recently updated first, then the newest id, as ChatConversationService::recent orders them. */
export function recentConversationsOf(
    state: DemoState,
    limit: number,
): ChatConversationRow[] {
    return [...state.tables.chat_conversations]
        .sort(
            (left, right) =>
                right.updated_at.localeCompare(left.updated_at) ||
                right.id - left.id,
        )
        .slice(0, limit);
}

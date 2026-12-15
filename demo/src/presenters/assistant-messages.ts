import { formatNumber, translateText, type Locale } from '@/lib/i18n';
import type { AssistantProposal, ChatMessage, ProposalKind } from '@/types';
import {
    confirmedPositionOf,
    entriesOf,
    isFinalAnswer,
    proposalsOf,
} from '../domain/chat-rows';
import type { ChatProposalRow, DemoState } from '../state/types';
import { languageTag } from '../support/labels';

const TOOL_LABELS: Record<string, string> = {
    search_library: 'Consultou a biblioteca',
    get_queue: 'Consultou a fila',
    get_shopping_list: 'Consultou as compras',
    reading_stats: 'Calculou estatísticas',
    search_notes: 'Procurou nas notas',
    find_books: 'Buscou livros novos',
    lookup_price: 'Consultou o preço',
    lookup_author: 'Consultou o autor',
    propose_action: 'Preparou uma proposta',
};
const OTHER_TOOL_LABEL = 'Consultou os dados';

const KIND_LABELS: Record<ProposalKind, string> = {
    add_to_queue: 'Adicionar à fila',
    add_to_shopping: 'Adicionar à lista de compras',
    mark_want_to_read: 'Marcar como quero ler',
    save_suggestion: 'Salvar como sugestão',
    rate_book: 'Avaliar livro',
    change_status: 'Mudar o status de leitura',
    add_note: 'Adicionar nota',
    set_goal: 'Definir meta de leitura',
};

function toolLabelOf(locale: Locale, toolName: string): string {
    return translateText(locale, TOOL_LABELS[toolName] ?? OTHER_TOOL_LABEL);
}

function positionLabelOf(locale: Locale, position: number): string {
    return translateText(locale, 'posição :position', {
        position: formatNumber(languageTag(locale), position),
    });
}

/** A proposal belongs to the first answer stored after it was made. */
function precedes(proposal: ChatProposalRow, entryId: number): boolean {
    return (
        proposal.after_entry_id === null || proposal.after_entry_id < entryId
    );
}

function detailOf(
    locale: Locale,
    proposal: ChatProposalRow,
    queueEnd: number,
): string | null {
    if (proposal.kind !== 'add_to_queue') {
        return null;
    }

    if (proposal.status === 'pending') {
        return positionLabelOf(locale, queueEnd + 1);
    }

    const position = confirmedPositionOf(proposal);

    if (proposal.status === 'discarded' || position === null) {
        return null;
    }

    return positionLabelOf(locale, position);
}

function proposalCardOf(
    locale: Locale,
    proposal: ChatProposalRow,
    queueEnd: number,
): AssistantProposal {
    return {
        id: proposal.id,
        kind: proposal.kind,
        status: proposal.status,
        label: translateText(locale, KIND_LABELS[proposal.kind]),
        title:
            proposal.kind === 'set_goal'
                ? translateText(locale, 'Meta de leitura')
                : proposal.title,
        author: proposal.author,
        detail: detailOf(locale, proposal, queueEnd),
    };
}

/** The highest queue position, or 0 when the queue is empty. */
function queueEndOf(state: DemoState): number {
    return Math.max(
        0,
        ...state.tables.queue_items.map((item) => item.position),
    );
}

/** ChatPresenter::messages: the thread as the assistant page shows it. */
export function chatMessagesOf(
    state: DemoState,
    locale: Locale,
    conversationId: number,
): ChatMessage[] {
    const queueEnd = queueEndOf(state);
    const messages: ChatMessage[] = [];
    let toolNames: string[] = [];
    let unplaced = proposalsOf(state, conversationId);

    for (const entry of entriesOf(state, conversationId)) {
        if (entry.role === 'user') {
            toolNames = [];
            messages.push({ role: 'user', text: entry.content, tools: [] });

            continue;
        }

        if (entry.role === 'tool') {
            toolNames.push(entry.tool_name ?? '');

            continue;
        }

        if (!isFinalAnswer(entry)) {
            continue;
        }

        const placed = unplaced.filter((proposal) =>
            precedes(proposal, entry.id),
        );

        unplaced = unplaced.filter((proposal) => !precedes(proposal, entry.id));
        messages.push({
            role: 'assistant',
            text: entry.content,
            tools: [
                ...new Set(toolNames.map((name) => toolLabelOf(locale, name))),
            ],
            books: [],
            proposals: placed.map((proposal) =>
                proposalCardOf(locale, proposal, queueEnd),
            ),
        });
    }

    return messages;
}

import { formatNumber, translateText, type Locale } from '@/lib/i18n';
import type {
    AssistantBook,
    AssistantProposal,
    ChatMessage,
    ProposalKind,
} from '@/types';
import {
    confirmedPositionOf,
    entriesOf,
    isFinalAnswer,
    proposalsOf,
} from '../domain/chat-rows';
import type { ReadModel } from '../domain/read-model';
import type { ChatEntryRow, ChatProposalRow, DemoState } from '../state/types';
import { languageTag } from '../support/labels';
import { normalizeSearch } from '../support/names';
import { bookCard } from './books';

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
const BOOK_TOOLS = ['search_library', 'compare_books', 'related_to'];
const MAX_BOOK_CARDS = 8;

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

type ToolBook = { id: number; title: string };

function isToolBook(book: unknown): book is ToolBook {
    return (
        typeof book === 'object' &&
        book !== null &&
        'id' in book &&
        Number.isInteger(book.id) &&
        'title' in book &&
        typeof book.title === 'string' &&
        normalizeSearch(book.title) !== ''
    );
}

/** The export stores every tool result as a JSON object. */
function resultBooksOf(entry: ChatEntryRow): ToolBook[] {
    const { books } = JSON.parse(entry.content) as { books?: unknown };

    return Array.isArray(books) ? books.filter(isToolBook) : [];
}

/** A Map keeps the order of appearance, which the cards follow. */
function mentionedBookIds(
    toolEntries: ChatEntryRow[],
    answer: string,
): number[] {
    const titles = new Map<number, string>();

    for (const entry of toolEntries) {
        if (!BOOK_TOOLS.includes(entry.tool_name ?? '')) {
            continue;
        }

        for (const { id, title } of resultBooksOf(entry)) {
            if (!titles.has(id)) {
                titles.set(id, title);
            }
        }
    }

    const normalizedAnswer = normalizeSearch(answer);

    return [...titles]
        .filter(([, title]) =>
            normalizedAnswer.includes(normalizeSearch(title)),
        )
        .map(([id]) => id)
        .slice(0, MAX_BOOK_CARDS);
}

function bookCardsOf(
    model: ReadModel,
    toolEntries: ChatEntryRow[],
    answer: string,
): AssistantBook[] {
    return mentionedBookIds(toolEntries, answer).flatMap((bookId) => {
        const book = model.state.tables.books.find(({ id }) => id === bookId);

        if (book === undefined) {
            return [];
        }

        const { id, title, authors, cover_url, status, status_label } =
            bookCard(model, book);

        return [{ id, title, authors, cover_url, status, status_label }];
    });
}

/** ChatPresenter::messages: the thread as the assistant page shows it. */
export function chatMessagesOf(
    model: ReadModel,
    conversationId: number,
): ChatMessage[] {
    const { state, locale } = model;
    const queueEnd = queueEndOf(state);
    const messages: ChatMessage[] = [];
    let toolEntries: ChatEntryRow[] = [];
    let unplaced = proposalsOf(state, conversationId);

    for (const entry of entriesOf(state, conversationId)) {
        if (entry.role === 'user') {
            toolEntries = [];
            messages.push({ role: 'user', text: entry.content, tools: [] });

            continue;
        }

        if (entry.role === 'tool') {
            toolEntries.push(entry);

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
                ...new Set(
                    toolEntries.map((toolEntry) =>
                        toolLabelOf(locale, toolEntry.tool_name ?? ''),
                    ),
                ),
            ],
            books: bookCardsOf(model, toolEntries, entry.content),
            proposals: placed.map((proposal) =>
                proposalCardOf(locale, proposal, queueEnd),
            ),
        });
    }

    return messages;
}

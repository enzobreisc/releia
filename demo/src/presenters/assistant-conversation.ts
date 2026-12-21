import { shortDate, type Locale } from '@/lib/i18n';
import type {
    AssistantTurn,
    ChatMessage,
    ConversationCard,
    OpenBook,
} from '@/types';
import { authorNamesOf } from '../domain/books';
import { recentConversationsOf } from '../domain/chat-rows';
import type { ReadModel } from '../domain/read-model';
import { OLLAMA_MODEL } from '../support/ollama-model';
import { dayOf } from '../support/day';
import type { ChatConversationRow, DemoState } from '../state/types';
import { chatMessagesOf } from './assistant-messages';

const RECENT_LIMIT = 20;

/** The demo never runs a turn, so the turn endpoint always reports an idle assistant. */
export const IDLE_TURN: AssistantTurn = {
    status: 'idle',
    text: null,
    steps: [],
    partial: '',
    outcome: null,
    availability: null,
};

export function conversationCardsOf(
    state: DemoState,
    locale: Locale,
): ConversationCard[] {
    return recentConversationsOf(state, RECENT_LIMIT).map((conversation) => ({
        id: conversation.id,
        title: conversation.title,
        updated_at: shortDate(locale, dayOf(conversation.updated_at)),
    }));
}

/** ChatPresenter::openBook: a book that no longer exists is no context. */
export function openBookOf(
    model: ReadModel,
    bookId: number | null,
): OpenBook | null {
    const book = bookId === null ? undefined : model.bookById.get(bookId);

    if (book === undefined) {
        return null;
    }

    return {
        id: book.id,
        title: book.title,
        authors: authorNamesOf(model, book.id),
    };
}

type ConversationPageProps = {
    conversation: { id: number; title: string; book: OpenBook | null };
    messages: ChatMessage[];
    conversations: ConversationCard[];
    turn: AssistantTurn;
    model: string;
};

export function conversationPageProps(
    model: ReadModel,
    conversation: ChatConversationRow,
): ConversationPageProps {
    return {
        conversation: {
            id: conversation.id,
            title: conversation.title,
            book: openBookOf(model, conversation.book_id),
        },
        messages: chatMessagesOf(model, conversation.id),
        conversations: conversationCardsOf(model.state, model.locale),
        turn: IDLE_TURN,
        model: OLLAMA_MODEL,
    };
}

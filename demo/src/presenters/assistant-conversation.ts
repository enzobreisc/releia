import { shortDate, type Locale } from '@/lib/i18n';
import type { AssistantTurn, ChatMessage, ConversationCard } from '@/types';
import { recentConversationsOf } from '../domain/chat-rows';
import type { ReadModel } from '../domain/read-model';
import { OLLAMA_MODEL } from '../support/ollama-model';
import { dayOf } from '../support/day';
import type { DemoState } from '../state/types';
import { chatMessagesOf } from './assistant-messages';

const RECENT_LIMIT = 20;

/** The demo never runs a turn, so the turn endpoint always reports an idle assistant. */
export const IDLE_TURN: AssistantTurn = {
    status: 'idle',
    text: null,
    steps: [],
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

type ConversationPageProps = {
    conversation: { id: number; title: string };
    messages: ChatMessage[];
    conversations: ConversationCard[];
    turn: AssistantTurn;
    model: string;
};

export function conversationPageProps(
    model: ReadModel,
    conversationId: number,
    title: string,
): ConversationPageProps {
    return {
        conversation: { id: conversationId, title },
        messages: chatMessagesOf(model.state, model.locale, conversationId),
        conversations: conversationCardsOf(model.state, model.locale),
        turn: IDLE_TURN,
        model: OLLAMA_MODEL,
    };
}

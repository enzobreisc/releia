import type { ConversationCard, OpenBook } from '@/types';
import type { ReadModel } from '../domain/read-model';
import { OLLAMA_MODEL } from '../support/ollama-model';
import { conversationCardsOf, openBookOf } from './assistant-conversation';

type AssistantStartProps = {
    book: OpenBook | null;
    conversations: ConversationCard[];
    model: string;
};

/** The model availability is deferred, so it is not sent with the start page. */
export function assistantStartPageProps(
    model: ReadModel,
    bookId: number | null,
): AssistantStartProps {
    return {
        book: openBookOf(model, bookId),
        conversations: conversationCardsOf(model.state, model.locale),
        model: OLLAMA_MODEL,
    };
}

import type { ConversationCard } from '@/types';
import type { ReadModel } from '../domain/read-model';
import { OLLAMA_MODEL } from '../support/ollama-model';
import { conversationCardsOf } from './assistant-conversation';

type AssistantStartProps = {
    conversations: ConversationCard[];
    model: string;
};

/** The model availability is deferred, so it is not sent with the start page. */
export function assistantStartPageProps(model: ReadModel): AssistantStartProps {
    return {
        conversations: conversationCardsOf(model.state, model.locale),
        model: OLLAMA_MODEL,
    };
}

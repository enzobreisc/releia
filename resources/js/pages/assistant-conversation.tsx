import { AssistantFrame } from '@/components/assistant/assistant-frame';
import { Composer } from '@/components/assistant/composer';
import { ConversationNoticeBox } from '@/components/assistant/conversation-notice';
import { ConversationsSheetButton } from '@/components/assistant/conversations-sheet-button';
import { DeleteConversation } from '@/components/assistant/delete-conversation';
import { Thread } from '@/components/assistant/thread';
import {
    ASSISTANT_MESSAGE_MAX_LENGTH,
    useAssistantComposer,
    useFocusWhenEnabled,
} from '@/hooks/use-assistant-composer';
import { useAssistantTurn } from '@/hooks/use-assistant-turn';
import { useModelAvailability } from '@/hooks/use-model-availability';
import { useScrollToLatest } from '@/hooks/use-scroll-to-latest';
import { conversationNoticeOf } from '@/lib/assistant';
import { store } from '@/routes/assistant/messages';
import type {
    AssistantTurn,
    ChatMessage,
    ConversationCard,
    SuggestionAvailability,
} from '@/types';

type AssistantConversationProps = {
    conversation: { id: number; title: string };
    messages: ChatMessage[];
    conversations: ConversationCard[];
    turn: AssistantTurn;
    modelAvailability?: SuggestionAvailability;
    model: string;
};

export default function AssistantConversation({
    conversation,
    messages,
    conversations,
    turn,
    modelAvailability,
    model,
}: AssistantConversationProps) {
    const liveTurn = useAssistantTurn(conversation.id, turn);
    const composer = useAssistantComposer(store.url(conversation.id));
    const availability = useModelAvailability(modelAvailability);
    const isRunning = liveTurn.status === 'running';
    const isDisabled =
        isRunning || composer.isSending || availability.unavailability !== null;
    const notice = conversationNoticeOf(liveTurn, modelAvailability);
    const latestKey = [
        messages.length,
        liveTurn.status,
        liveTurn.steps.length,
        liveTurn.outcome,
    ].join('|');
    const latestRef = useScrollToLatest(latestKey);

    useFocusWhenEnabled(composer.fieldRef, isDisabled);

    return (
        <AssistantFrame
            conversations={conversations}
            activeConversationId={conversation.id}
            actions={
                <div className="flex items-center gap-2">
                    <ConversationsSheetButton
                        conversations={conversations}
                        activeConversationId={conversation.id}
                    />
                    <DeleteConversation conversationId={conversation.id} />
                </div>
            }
        >
            <Thread messages={messages} turn={liveTurn}>
                <ConversationNoticeBox
                    notice={notice}
                    model={model}
                    isChecking={availability.isChecking}
                    isDisabled={isDisabled}
                    onCheckAgain={availability.checkAgain}
                    onRetry={() => composer.send(liveTurn.text ?? '')}
                />
            </Thread>
            <Composer
                text={composer.text}
                fieldRef={composer.fieldRef}
                isDisabled={isDisabled}
                remaining={composer.remaining}
                isCounterVisible={composer.isCounterVisible}
                maxLength={ASSISTANT_MESSAGE_MAX_LENGTH}
                serverError={composer.serverError}
                onTextChange={composer.changeText}
                onSubmit={composer.submit}
            />
            <div ref={latestRef} className="max-md:scroll-mb-42" />
        </AssistantFrame>
    );
}

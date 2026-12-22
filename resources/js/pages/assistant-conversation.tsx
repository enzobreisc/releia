import { router } from '@inertiajs/react';
import { AssistantFrame } from '@/components/assistant/assistant-frame';
import { BookContextChip } from '@/components/assistant/book-context-chip';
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
import { useTranslation } from '@/hooks/use-translation';
import { CONTINUE_MESSAGE, conversationNoticeOf } from '@/lib/assistant';
import { destroy as forgetBook } from '@/routes/assistant/book';
import { store } from '@/routes/assistant/messages';
import type {
    AssistantTurn,
    ChatMessage,
    ConversationCard,
    OpenBook,
    SuggestionAvailability,
} from '@/types';

type AssistantConversationProps = {
    conversation: { id: number; title: string; book: OpenBook | null };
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
    const { t } = useTranslation();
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
    const latestRef = useScrollToLatest(latestKey, liveTurn.partial.length);

    useFocusWhenEnabled(composer.fieldRef, isDisabled);

    return (
        <AssistantFrame
            conversations={conversations}
            activeConversationId={conversation.id}
        >
            <div className="flex flex-1 flex-col max-md:-mb-42 md:-mb-26">
                <div className="flex flex-1 flex-col gap-7">
                    <div className="flex items-center justify-between gap-2">
                        {conversation.book !== null ? (
                            <BookContextChip
                                book={conversation.book}
                                onRemove={() =>
                                    router.delete(
                                        forgetBook.url(conversation.id),
                                        {
                                            preserveScroll: true,
                                            preserveState: true,
                                        },
                                    )
                                }
                            />
                        ) : (
                            <span />
                        )}
                        <div className="flex gap-2">
                            <ConversationsSheetButton
                                conversations={conversations}
                                activeConversationId={conversation.id}
                            />
                            <DeleteConversation
                                conversationId={conversation.id}
                            />
                        </div>
                    </div>
                    <Thread messages={messages} turn={liveTurn}>
                        <ConversationNoticeBox
                            notice={notice}
                            model={model}
                            isChecking={availability.isChecking}
                            isDisabled={isDisabled}
                            onCheckAgain={availability.checkAgain}
                            onRetry={() => composer.send(liveTurn.text ?? '')}
                            onContinue={() =>
                                composer.send(t(CONTINUE_MESSAGE))
                            }
                        />
                    </Thread>
                    <div
                        ref={latestRef}
                        className="scroll-mb-40 max-md:scroll-mb-56"
                    />
                </div>
                <div className="sticky bottom-0 bg-bg pt-4 pb-6 max-md:bottom-[calc(4.25rem+max(0.75rem,env(safe-area-inset-bottom)))]">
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
                </div>
            </div>
        </AssistantFrame>
    );
}

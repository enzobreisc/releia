import { Head, router } from '@inertiajs/react';
import { AssistantFrame } from '@/components/assistant/assistant-frame';
import { BookContextChip } from '@/components/assistant/book-context-chip';
import { Composer } from '@/components/assistant/composer';
import { ConversationsSheetButton } from '@/components/assistant/conversations-sheet-button';
import { ModelNotice } from '@/components/assistant/model-notice';
import { StarterQuestions } from '@/components/assistant/starter-questions';
import { LogoMark } from '@/components/icons';
import {
    ASSISTANT_MESSAGE_MAX_LENGTH,
    useAssistantComposer,
    useFocusWhenEnabled,
} from '@/hooks/use-assistant-composer';
import { useModelAvailability } from '@/hooks/use-model-availability';
import { useTranslation } from '@/hooks/use-translation';
import { index, store } from '@/routes/assistant';
import type {
    ConversationCard,
    OpenBook,
    SuggestionAvailability,
} from '@/types';

type AssistantProps = {
    book: OpenBook | null;
    conversations: ConversationCard[];
    modelAvailability?: SuggestionAvailability;
    model: string;
};

const LOGO_SIZE = 40;

export default function Assistant({
    book,
    conversations,
    modelAvailability,
    model,
}: AssistantProps) {
    const { t } = useTranslation();
    const composer = useAssistantComposer(store.url(), book?.id ?? null);
    const availability = useModelAvailability(modelAvailability);
    const isDisabled =
        composer.isSending || availability.unavailability !== null;

    useFocusWhenEnabled(composer.fieldRef, isDisabled);

    return (
        <AssistantFrame conversations={conversations}>
            <Head title={t('Assistente')} />
            <div className="flex justify-end">
                <ConversationsSheetButton conversations={conversations} />
            </div>
            <section className="flex flex-1 flex-col items-center justify-center gap-6">
                <LogoMark size={LOGO_SIZE} />
                <h1 className="text-center font-display text-display font-bold max-md:text-heading">
                    {t('Em que posso ajudar?')}
                </h1>
                <div className="flex w-full max-w-2xl flex-col gap-3">
                    {book !== null && (
                        <div className="flex justify-center">
                            <BookContextChip
                                book={book}
                                onRemove={() => router.visit(index.url())}
                            />
                        </div>
                    )}
                    {availability.unavailability !== null && (
                        <ModelNotice
                            availability={availability.unavailability}
                            model={model}
                            isChecking={availability.isChecking}
                            onCheckAgain={availability.checkAgain}
                        />
                    )}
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
                    <StarterQuestions
                        isAboutBook={book !== null}
                        isDisabled={isDisabled}
                        onChoose={(question) => {
                            composer.changeText(question);
                            composer.fieldRef.current?.focus();
                        }}
                    />
                </div>
            </section>
        </AssistantFrame>
    );
}

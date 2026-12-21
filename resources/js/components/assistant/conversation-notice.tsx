import type { ConversationNotice } from '@/lib/assistant';
import { ModelNotice } from './model-notice';
import { TurnFailureNotice } from './turn-failure-notice';

export function ConversationNoticeBox({
    notice,
    model,
    isChecking,
    isDisabled,
    onCheckAgain,
    onRetry,
    onContinue,
}: {
    notice: ConversationNotice | null;
    model: string;
    isChecking: boolean;
    isDisabled: boolean;
    onCheckAgain: () => void;
    onRetry: () => void;
    onContinue: () => void;
}) {
    if (notice === null) {
        return null;
    }

    if (notice.kind === 'model') {
        return (
            <ModelNotice
                availability={notice.availability}
                model={model}
                isChecking={isChecking}
                onCheckAgain={onCheckAgain}
            />
        );
    }

    return (
        <TurnFailureNotice
            outcome={notice.outcome}
            isDisabled={isDisabled}
            onRetry={onRetry}
            onContinue={onContinue}
        />
    );
}

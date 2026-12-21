import type {
    AssistantTurn,
    ChatMessage,
    SuggestionAvailability,
    TurnOutcome,
} from '@/types';

export type UnavailableAvailability = Exclude<SuggestionAvailability, 'ready'>;

export type FailedOutcome = Exclude<
    TurnOutcome,
    'answered' | 'model_unavailable'
>;

const CONTINUABLE_OUTCOMES: readonly FailedOutcome[] = [
    'timed_out',
    'no_answer',
];

export const CONTINUE_MESSAGE =
    'Continue de onde parou, com o que você já consultou.';

export function isContinuable(outcome: FailedOutcome): boolean {
    return CONTINUABLE_OUTCOMES.includes(outcome);
}

export type ConversationNotice =
    | { kind: 'model'; availability: UnavailableAvailability }
    | { kind: 'failure'; outcome: FailedOutcome };

/**
 * The backend stores the question before the model starts, so a running turn's
 * question may already be the last message; it is shown as pending only until then.
 */
export function pendingQuestionOf(
    turn: AssistantTurn,
    messages: ChatMessage[],
): string | null {
    if (turn.status !== 'running') {
        return null;
    }

    const question = turn.text ?? '';
    const lastMessage = messages.at(-1);

    if (lastMessage?.role === 'user' && lastMessage.text === question) {
        return null;
    }

    return question;
}

export function unavailabilityOf(
    availability: SuggestionAvailability | null | undefined,
): UnavailableAvailability | null {
    if (
        availability === undefined ||
        availability === null ||
        availability === 'ready'
    ) {
        return null;
    }

    return availability;
}

/** A model problem outranks a finished turn's failure; the turn's own availability says which problem. */
export function conversationNoticeOf(
    turn: AssistantTurn,
    availability: SuggestionAvailability | undefined,
): ConversationNotice | null {
    const outcome = turn.status === 'done' ? turn.outcome : null;

    if (outcome === 'model_unavailable') {
        return modelNotice(
            unavailabilityOf(turn.availability) ??
                unavailabilityOf(availability),
        );
    }

    if (outcome !== null && outcome !== 'answered') {
        return { kind: 'failure', outcome };
    }

    return modelNotice(unavailabilityOf(availability));
}

function modelNotice(
    availability: UnavailableAvailability | null,
): ConversationNotice | null {
    return availability === null ? null : { kind: 'model', availability };
}

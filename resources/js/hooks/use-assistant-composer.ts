import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { RefObject } from 'react';

/** Matches InputLimits::CHAT_MESSAGE on the server. */
export const ASSISTANT_MESSAGE_MAX_LENGTH = 1000;

const COUNTER_VISIBLE_FROM_REMAINING = 100;

type SendOptions = { clearsText: boolean };

export function useAssistantComposer(
    submitUrl: string,
    bookId: number | null = null,
) {
    const [text, setText] = useState('');
    const [serverError, setServerError] = useState<string | null>(null);
    const [isSending, setSending] = useState(false);
    const fieldRef = useRef<HTMLTextAreaElement>(null);
    const remaining = ASSISTANT_MESSAGE_MAX_LENGTH - text.length;

    function post(message: string, { clearsText }: SendOptions) {
        setSending(true);

        router.post(
            submitUrl,
            bookId === null
                ? { text: message }
                : { text: message, book_id: bookId },
            {
                preserveState: true,
                preserveScroll: true,
                onSuccess: () => {
                    if (clearsText) {
                        setText('');
                    }
                },
                onError: (errors) => setServerError(errors.text ?? null),
                onFinish: () => setSending(false),
            },
        );
    }

    function changeText(value: string) {
        setText(value);
        setServerError(null);
    }

    function submit() {
        const message = text.trim();

        if (message === '' || isSending) {
            return;
        }

        post(message, { clearsText: true });
    }

    function send(message: string) {
        if (isSending) {
            return;
        }

        post(message, { clearsText: false });
    }

    return {
        text,
        changeText,
        fieldRef,
        isSending,
        serverError,
        remaining,
        isCounterVisible: remaining <= COUNTER_VISIBLE_FROM_REMAINING,
        submit,
        send,
    };
}

export function useFocusWhenEnabled(
    fieldRef: RefObject<HTMLTextAreaElement | null>,
    isDisabled: boolean,
) {
    useEffect(() => {
        if (!isDisabled) {
            fieldRef.current?.focus();
        }
    }, [fieldRef, isDisabled]);
}

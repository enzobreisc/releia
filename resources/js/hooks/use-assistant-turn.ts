import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { JSON_HEADERS } from '@/lib/http';
import { turn as turnRoute } from '@/routes/assistant';
import type { AssistantTurn } from '@/types';

const POLL_INTERVAL_MS = 400;

const RELOADED_PROPS = ['messages', 'conversations', 'turn'];

type Observation = { base: AssistantTurn; next: AssistantTurn };

/**
 * Polls a running turn and reloads the page once it ends. Polled data overrides the props only
 * until the reload brings new props, so a turn finished before the visit never starts polling.
 */
export function useAssistantTurn(conversationId: number, turn: AssistantTurn) {
    const [observation, setObservation] = useState<Observation | null>(null);
    const latestTurn = useRef(turn);

    useEffect(() => {
        latestTurn.current = turn;
    });

    useEffect(() => {
        if (turn.status !== 'running') {
            return;
        }

        const controller = new AbortController();
        let isActive = true;
        let timer: number | undefined;

        async function poll() {
            try {
                const response = await fetch(turnRoute.url(conversationId), {
                    headers: JSON_HEADERS,
                    signal: controller.signal,
                });
                const next = (await response.json()) as AssistantTurn;

                if (!isActive) {
                    return;
                }

                // The finished turn is not shown from here: the streamed text stays until the reload brings the message.
                if (next.status !== 'running') {
                    router.reload({ only: RELOADED_PROPS });

                    return;
                }

                setObservation({ base: latestTurn.current, next });
            } catch {
                if (!isActive) {
                    return;
                }
            }

            timer = window.setTimeout(poll, POLL_INTERVAL_MS);
        }

        timer = window.setTimeout(poll, POLL_INTERVAL_MS);

        return () => {
            isActive = false;
            controller.abort();
            window.clearTimeout(timer);
        };
    }, [conversationId, turn.status]);

    return observation?.base === turn ? observation.next : turn;
}

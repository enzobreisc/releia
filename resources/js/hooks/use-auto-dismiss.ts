import { useEffect, useRef } from 'react';
import { remainingAfterPause } from '@/lib/auto-dismiss';

/** Calls `onDismiss` once the time left runs out; a pause keeps the time already spent. */
export function useAutoDismiss(
    onDismiss: () => void,
    delayMs: number,
    { enabled, paused }: { enabled: boolean; paused: boolean },
) {
    const onDismissRef = useRef(onDismiss);
    const remainingMsRef = useRef(delayMs);

    useEffect(() => {
        onDismissRef.current = onDismiss;
    });

    useEffect(() => {
        if (!enabled || paused) {
            return;
        }

        const startedAt = Date.now();
        const timer = window.setTimeout(
            () => onDismissRef.current(),
            remainingMsRef.current,
        );

        return () => {
            window.clearTimeout(timer);
            remainingMsRef.current = remainingAfterPause(
                remainingMsRef.current,
                startedAt,
                Date.now(),
            );
        };
    }, [enabled, paused]);
}

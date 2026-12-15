import { useEffect, useRef } from 'react';

/** How far below the window the end may be for the reader to still count as following it. */
const FOLLOWING_DISTANCE_PX = 160;

/**
 * Brings the element after the conversation into view whenever `trigger` changes. Growth of a
 * streamed answer only moves the page while the reader is still at its end.
 */
export function useScrollToLatest(trigger: string, streamedLength: number) {
    const anchorRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        anchorRef.current?.scrollIntoView({ block: 'end' });
    }, [trigger]);

    useEffect(() => {
        const anchor = anchorRef.current;

        if (anchor === null || streamedLength === 0) {
            return;
        }

        const distanceBelowWindow =
            anchor.getBoundingClientRect().bottom - window.innerHeight;

        if (distanceBelowWindow <= FOLLOWING_DISTANCE_PX) {
            anchor.scrollIntoView({ block: 'end' });
        }
    }, [streamedLength]);

    return anchorRef;
}

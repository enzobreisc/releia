import { useEffect, useRef } from 'react';

/** Brings the element after the conversation into view whenever `trigger` changes. */
export function useScrollToLatest(trigger: string) {
    const anchorRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        anchorRef.current?.scrollIntoView({ block: 'end' });
    }, [trigger]);

    return anchorRef;
}

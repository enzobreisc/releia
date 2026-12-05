import { useEffect, useRef } from 'react';

/** Below the md breakpoint the confirmation panel stacks under the results. */
const STACKED_LAYOUT_QUERY = '(max-width: 47.99rem)';

export function useRevealOnOpen<T extends HTMLElement>(open: boolean) {
    const ref = useRef<T>(null);

    useEffect(() => {
        if (open && window.matchMedia(STACKED_LAYOUT_QUERY).matches) {
            ref.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }, [open]);

    return ref;
}

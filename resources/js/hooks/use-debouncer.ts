import { useEffect, useState } from 'react';
import { createDebouncer, type Debouncer } from '@/lib/debouncer';

export function useDebouncer(delayMs: number): Debouncer {
    const [debouncer] = useState(() => createDebouncer(delayMs));

    useEffect(() => debouncer.cancel, [debouncer]);

    return debouncer;
}

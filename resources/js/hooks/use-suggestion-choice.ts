import { useState } from 'react';
import type { Choosing } from '@/components/suggestion-editions';

export function useSuggestionChoice() {
    const [choosing, setChoosing] = useState<Choosing | null>(null);

    return {
        choosing,
        choose: setChoosing,
        close: () => setChoosing(null),
    };
}

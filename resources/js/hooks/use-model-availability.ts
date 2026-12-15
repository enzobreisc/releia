import { router } from '@inertiajs/react';
import { useState } from 'react';
import { unavailabilityOf } from '@/lib/assistant';
import type { SuggestionAvailability } from '@/types';

export function useModelAvailability(
    availability: SuggestionAvailability | undefined,
) {
    const [isChecking, setChecking] = useState(false);

    function checkAgain() {
        setChecking(true);
        router.reload({
            only: ['modelAvailability'],
            onFinish: () => setChecking(false),
        });
    }

    return {
        unavailability: unavailabilityOf(availability),
        isChecking,
        checkAgain,
    };
}

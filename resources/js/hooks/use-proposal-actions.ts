import { router } from '@inertiajs/react';
import { useState } from 'react';
import {
    confirm as confirmRoute,
    discard as discardRoute,
} from '@/routes/assistant/proposals';

const REFRESHED_PROPS = ['messages', 'toast', 'counts', 'reading_now'];

export function useProposalActions() {
    const [isBusy, setBusy] = useState(false);

    function send(submitUrl: string, ids: number[]) {
        setBusy(true);

        router.post(
            submitUrl,
            { ids },
            {
                preserveScroll: true,
                only: REFRESHED_PROPS,
                onFinish: () => setBusy(false),
            },
        );
    }

    return {
        isBusy,
        confirm: (ids: number[]) => send(confirmRoute.url(), ids),
        discard: (ids: number[]) => send(discardRoute.url(), ids),
    };
}

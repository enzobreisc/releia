import { useState } from 'react';
import {
    reviewReason,
    sessionMinutes,
    type SessionReviewLimits,
} from '@/lib/session';
import type { SessionAdjustments } from '@/lib/session-review';

export function useSessionReview(
    limits: SessionReviewLimits,
    seconds: number,
    pagesGained: number,
) {
    const reason = reviewReason(limits, seconds, pagesGained);
    const [minutes, setMinutes] = useState('');
    const [pagesRead, setPagesRead] = useState('');

    function open() {
        setMinutes(String(sessionMinutes(seconds)));
        setPagesRead(String(pagesGained));
    }

    function adjustments(): SessionAdjustments {
        return {
            minutes: Math.max(1, Number(minutes) || 1),
            pages_read: Math.min(
                pagesGained,
                Math.max(1, Number(pagesRead) || 1),
            ),
        };
    }

    return {
        reason,
        minutes,
        pagesRead,
        setMinutes,
        setPagesRead,
        open,
        adjustments,
    };
}

export type SessionReview = ReturnType<typeof useSessionReview>;

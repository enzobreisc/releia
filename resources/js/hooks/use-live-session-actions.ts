import { router } from '@inertiajs/react';
import { useState } from 'react';
import type { SessionReview } from '@/hooks/use-session-review';
import type { SessionAdjustments } from '@/lib/session-review';
import {
    finish,
    page as pageRoute,
    pause,
    resume,
} from '@/routes/live-session';

export function useLiveSessionActions(
    isOnLastPage: boolean,
    review: SessionReview,
) {
    const [isFinishing, setFinishing] = useState(false);
    const [isAskingToFinishBook, setAskingToFinishBook] = useState(false);
    const [isReviewing, setReviewing] = useState(false);
    const [adjustments, setAdjustments] = useState<SessionAdjustments | null>(
        null,
    );

    function moveToPage(page: number) {
        router.patch(pageRoute.url(), { page }, { preserveScroll: true });
    }

    function togglePause(isPaused: boolean) {
        router.post((isPaused ? resume : pause).url());
    }

    function finishSession(shouldFinishBook = false) {
        router.post(
            finish.url(),
            { finish_book: shouldFinishBook, ...adjustments },
            {
                onStart: () => setFinishing(true),
                onFinish: () => setFinishing(false),
            },
        );
    }

    function requestFinish() {
        if (review.reason !== null) {
            review.open();
            setReviewing(true);

            return;
        }

        proceedToFinish();
    }

    function confirmReview() {
        setAdjustments(review.adjustments());
        setReviewing(false);
        proceedToFinish();
    }

    function closeReview() {
        setReviewing(false);
    }

    function proceedToFinish() {
        if (isOnLastPage) {
            setAskingToFinishBook(true);

            return;
        }

        finishSession();
    }

    function closeFinishPrompt() {
        setAskingToFinishBook(false);
    }

    return {
        isFinishing,
        isReviewOpen: isReviewing && review.reason !== null,
        isFinishPromptOpen: isAskingToFinishBook && isOnLastPage,
        moveToPage,
        togglePause,
        finishSession,
        requestFinish,
        confirmReview,
        closeReview,
        closeFinishPrompt,
    };
}

export type LiveSessionActions = ReturnType<typeof useLiveSessionActions>;

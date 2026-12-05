import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { UNDO_WINDOW_MS, undoRequest } from '@/lib/undo';
import { dismiss as dismissRoute } from '@/routes/suggestions';
import type { Suggestion } from '@/types';
import type { RequestOptions } from './use-suggestion-requests';

export type SuggestionSection = 'request' | 'pending';

export type SuggestionPlace = { section: SuggestionSection; index: number };

export type Dismissal = SuggestionPlace & {
    suggestion: Suggestion;
    toastId: string;
    undoToken: string;
};

/**
 * "Sem interesse" leaves a strip in the row's place until its undo runs out. The strip belongs to the
 * dismissal notice: any newer notice (an undo, another action) replaces it.
 */
export function useSuggestionDismissals(options: RequestOptions) {
    const notice = usePage().props.toast;
    const [recorded, setRecorded] = useState<Dismissal | null>(null);
    const dismissal =
        recorded !== null && notice?.id === recorded.toastId ? recorded : null;

    useEffect(() => {
        if (recorded === null) {
            return;
        }

        const timer = window.setTimeout(
            () => setRecorded(null),
            UNDO_WINDOW_MS,
        );

        return () => window.clearTimeout(timer);
    }, [recorded]);

    function dismiss(suggestion: Suggestion, place: SuggestionPlace) {
        router.visit(dismissRoute(suggestion.id), {
            ...options,
            onSuccess: (page) => {
                const dismissNotice = page.props.toast;

                setRecorded(
                    dismissNotice?.undo
                        ? {
                              ...place,
                              suggestion,
                              toastId: dismissNotice.id,
                              undoToken: dismissNotice.undo,
                          }
                        : null,
                );
            },
        });
    }

    function undo() {
        if (dismissal === null) {
            return;
        }

        setRecorded(null);
        undoRequest(dismissal.undoToken);
    }

    return { dismissal, dismiss, undo };
}

export type SuggestionDismissals = ReturnType<typeof useSuggestionDismissals>;

export type CloseSignal = 'escape' | 'control';

export type CloseStep = 'close' | 'confirm' | 'edit';

/** Closing a dialog with typed input asks first; Escape on that question goes back to editing. */
export function nextCloseStep(
    { isDirty, isConfirming }: { isDirty: boolean; isConfirming: boolean },
    signal: CloseSignal,
): CloseStep {
    if (!isDirty) {
        return 'close';
    }

    if (signal === 'escape' && isConfirming) {
        return 'edit';
    }

    return 'confirm';
}

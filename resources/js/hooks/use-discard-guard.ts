import { useEffect, useState } from 'react';
import { nextCloseStep } from '@/lib/discard-guard';
import type { CloseSignal } from '@/lib/discard-guard';

export function useDiscardGuard({
    isDirty,
    onClose,
}: {
    isDirty: boolean;
    onClose: () => void;
}) {
    const [confirming, setConfirming] = useState(false);
    const isConfirming = isDirty && confirming;

    function dismiss(signal: CloseSignal) {
        const step = nextCloseStep({ isDirty, isConfirming }, signal);

        if (step === 'close') {
            onClose();

            return;
        }

        setConfirming(step === 'confirm');
    }

    useEffect(() => {
        function onKeyDown(event: KeyboardEvent) {
            if (event.key === 'Escape') {
                event.preventDefault();
                dismiss('escape');
            }
        }

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    });

    return {
        isConfirming,
        requestClose: () => dismiss('control'),
        keepEditing: () => setConfirming(false),
    };
}

import { useState } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { discardTimer } from './session-requests';

/** Two taps to discard: confirm() disappears with the menu bar window. */
export function DiscardButton({ label }: { label: string }) {
    const { t } = useTranslation();
    const [confirming, setConfirming] = useState(false);

    return (
        <button
            type="button"
            onClick={() => (confirming ? discardTimer() : setConfirming(true))}
            onBlur={() => setConfirming(false)}
            className={cn(
                'h-9 text-caption font-bold in-data-mobile:h-11 in-data-mobile:text-body',
                confirming ? 'text-danger' : 'text-muted hover:text-text',
            )}
        >
            {confirming ? t('confirmar: descartar sem salvar') : label}
        </button>
    );
}

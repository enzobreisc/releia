import { AddBookFrame } from '@/components/quick-log-add/add-book-frame';
import { ConfirmPhase } from '@/components/quick-log-add/confirm-phase';
import { OwnedPhase } from '@/components/quick-log-add/owned-phase';
import type { QuickLogAddProps } from '@/components/quick-log-add/types';
import { UnknownPhase } from '@/components/quick-log-add/unknown-phase';
import { WaitingPhase } from '@/components/quick-log-add/waiting-phase';
import { useTranslation } from '@/hooks/use-translation';

/** The phone screen the barcode Shortcut opens: confirms a scanned book and lists the round so far. */
export default function QuickLogAdd({
    outcome,
    isbn,
    candidate,
    owned,
    added,
}: QuickLogAddProps) {
    const { t } = useTranslation();
    const isWaiting = outcome === 'waiting' || outcome === 'invalid';

    return (
        <AddBookFrame
            title={
                isWaiting && added.length > 0
                    ? t('Adicionado')
                    : t('Adicionar livro')
            }
            closeLabel={isWaiting ? t('Concluir') : t('Cancelar')}
        >
            {isWaiting && (
                <WaitingPhase added={added} isInvalid={outcome === 'invalid'} />
            )}
            {outcome === 'found' && candidate && (
                <ConfirmPhase candidate={candidate} />
            )}
            {outcome === 'owned' && owned && <OwnedPhase book={owned} />}
            {outcome === 'unknown' && isbn && <UnknownPhase isbn={isbn} />}
        </AddBookFrame>
    );
}

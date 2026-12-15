import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { AssistantProposal, ProposalActions } from '@/types';
import { ProposalCaption } from './proposal-caption';

export function PendingProposalCard({
    proposal,
    isBusy,
    onConfirm,
    onDiscard,
}: ProposalActions & { proposal: AssistantProposal }) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-col gap-3 rounded-md bg-surface p-4 inset-ring inset-ring-primary">
            <ProposalCaption />
            <div className="flex flex-col gap-1">
                <p className="text-body font-semibold text-text">
                    {proposal.label}
                </p>
                <p className="text-body text-secondary">{proposal.title}</p>
                {proposal.author && (
                    <p className="text-caption text-muted">{proposal.author}</p>
                )}
                {proposal.detail && (
                    <p className="text-caption text-muted">{proposal.detail}</p>
                )}
            </div>
            <div className="flex flex-wrap gap-1.5">
                <Button
                    size="sm"
                    disabled={isBusy}
                    onClick={() => onConfirm([proposal.id])}
                >
                    {t('Confirmar')}
                </Button>
                <Button
                    variant="text"
                    size="sm"
                    disabled={isBusy}
                    onClick={() => onDiscard([proposal.id])}
                >
                    {t('Descartar')}
                </Button>
            </div>
        </div>
    );
}

import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { useProposalSelection } from '@/hooks/use-proposal-selection';
import type { AssistantProposal, ProposalActions } from '@/types';
import { ProposalCaption } from './proposal-caption';

export function BatchProposalCard({
    proposals,
    isBusy,
    onConfirm,
    onDiscard,
}: ProposalActions & { proposals: AssistantProposal[] }) {
    const { t } = useTranslation();
    const selection = useProposalSelection(
        proposals.map((proposal) => proposal.id),
    );
    const { selectedIds } = selection;
    const canAct = !isBusy && selectedIds.length > 0;

    return (
        <div className="flex flex-col gap-3 rounded-md bg-surface p-4 inset-ring inset-ring-primary">
            <ProposalCaption />
            <ul className="flex flex-col">
                {proposals.map((proposal) => (
                    <li key={proposal.id}>
                        <label className="flex cursor-pointer items-center gap-3 py-2 text-body">
                            <input
                                type="checkbox"
                                checked={selection.isSelected(proposal.id)}
                                onChange={() => selection.toggle(proposal.id)}
                                className="size-4 accent-accent"
                            />
                            <span className="font-semibold text-text">
                                {proposal.label}
                            </span>
                            <span className="text-secondary">
                                {proposal.title}
                            </span>
                            {proposal.detail && (
                                <span className="text-caption text-muted">
                                    {proposal.detail}
                                </span>
                            )}
                        </label>
                    </li>
                ))}
            </ul>
            <div className="flex flex-wrap gap-1.5">
                <Button
                    size="sm"
                    disabled={!canAct}
                    onClick={() => onConfirm(selectedIds)}
                >
                    {t('Confirmar :count', { count: selectedIds.length })}
                </Button>
                <Button
                    variant="text"
                    size="sm"
                    disabled={!canAct}
                    onClick={() => onDiscard(selectedIds)}
                >
                    {t('Descartar')}
                </Button>
            </div>
        </div>
    );
}

import { useProposalActions } from '@/hooks/use-proposal-actions';
import type { AssistantProposal } from '@/types';
import { BatchProposalCard } from './batch-proposal-card';
import { PendingProposalCard } from './pending-proposal-card';
import { SettledProposalRow } from './settled-proposal-row';

export function ProposalList({
    proposals,
}: {
    proposals: AssistantProposal[];
}) {
    const { isBusy, confirm, discard } = useProposalActions();
    const actions = { isBusy, onConfirm: confirm, onDiscard: discard };
    const pending = proposals.filter(
        (proposal) => proposal.status === 'pending',
    );
    const settled = proposals.filter(
        (proposal) => proposal.status !== 'pending',
    );
    const [onlyPending] = pending;

    return (
        <div aria-live="polite" className="flex flex-col gap-3">
            {pending.length === 1 && onlyPending && (
                <PendingProposalCard proposal={onlyPending} {...actions} />
            )}
            {pending.length > 1 && (
                <BatchProposalCard proposals={pending} {...actions} />
            )}
            {settled.map((proposal) => (
                <SettledProposalRow key={proposal.id} proposal={proposal} />
            ))}
        </div>
    );
}

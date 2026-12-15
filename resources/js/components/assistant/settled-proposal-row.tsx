import { CheckIcon } from '@/components/icons';
import { useTranslation } from '@/hooks/use-translation';
import type { AssistantProposal } from '@/types';

export function SettledProposalRow({
    proposal,
}: {
    proposal: AssistantProposal;
}) {
    const { t } = useTranslation();

    if (proposal.status === 'discarded') {
        return (
            <div className="rounded-md border border-dashed border-strong px-4 py-3 text-body text-muted">
                {t('Descartado: :title', { title: proposal.title })}
            </div>
        );
    }

    return (
        <div className="flex items-center gap-3 rounded-md bg-surface px-4 py-3 text-body text-secondary inset-ring inset-ring-border">
            <CheckIcon
                aria-hidden="true"
                width={16}
                height={16}
                className="shrink-0 text-accent"
            />
            <p>
                {proposal.detail === null
                    ? t('Confirmado: :label, :title.', {
                          label: proposal.label,
                          title: proposal.title,
                      })
                    : t('Confirmado: :label, :title (:detail).', {
                          label: proposal.label,
                          title: proposal.title,
                          detail: proposal.detail,
                      })}
            </p>
        </div>
    );
}

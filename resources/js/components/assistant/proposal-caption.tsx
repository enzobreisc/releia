import { useTranslation } from '@/hooks/use-translation';

export function ProposalCaption() {
    const { t } = useTranslation();

    return (
        <span className="font-mono text-caption text-link">
            {t('Proposta · nada é gravado sem a sua confirmação')}
        </span>
    );
}

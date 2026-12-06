import { useTranslation } from '@/hooks/use-translation';
import type { AuthorSummary } from '@/types';

const RATING_FRACTION_DIGITS = 1;

function SummaryStat({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div>
            <dt className="section-label">{label}</dt>
            <dd className="mt-0.5 font-display text-heading font-extrabold tabular-nums">
                {children}
            </dd>
        </div>
    );
}

export function AuthorSummaryStats({
    owned,
    summary,
}: {
    owned: number;
    summary: AuthorSummary;
}) {
    const { t, decimal, number } = useTranslation();

    return (
        <dl className="flex flex-wrap gap-x-12 gap-y-4">
            <SummaryStat label={t('livros lidos')}>
                {t(':read de :owned', {
                    read: number(summary.read),
                    owned: number(owned),
                })}
            </SummaryStat>
            <SummaryStat label={t('nota média')}>
                {summary.average_rating === null
                    ? '—'
                    : decimal(summary.average_rating, RATING_FRACTION_DIGITS)}
            </SummaryStat>
            <SummaryStat label={t('páginas lidas')}>
                {number(summary.pages_read)}
            </SummaryStat>
        </dl>
    );
}

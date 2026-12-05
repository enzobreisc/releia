import { useTranslation } from '@/hooks/use-translation';
import type { MonthSummary } from '@/lib/timeline';

function FooterStat({ label, children }: { label: string; children: string }) {
    return (
        <div>
            <dt className="mb-2 text-label font-bold text-muted">{label}</dt>
            <dd className="font-display text-title font-extrabold tabular-nums">
                {children}
            </dd>
        </div>
    );
}

export function MonthFooter({ summary }: { summary: MonthSummary }) {
    const { t, number, list } = useTranslation();

    return (
        <dl className="flex flex-wrap gap-x-14 gap-y-4 border-t border-border pt-5">
            <FooterStat label={t('Concluídos')}>
                {number(summary.finished.length)}
            </FooterStat>
            <FooterStat label={t('Maior dia')}>
                {t(':pages págs', { pages: number(summary.peakDay) })}
            </FooterStat>
            <FooterStat label={t('Avaliações')}>
                {summary.ratings.length === 0
                    ? '—'
                    : list(summary.ratings.map(String))}
            </FooterStat>
        </dl>
    );
}

import type { ReactNode } from 'react';
import { Button } from '@/components/form';
import { cardClass } from '@/components/card';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { ReadingHistory } from '@/types';

export function panelClass(className?: string) {
    return cardClass(cn('flex flex-col gap-6 rounded-md p-7', className));
}

export function PanelStat({
    label,
    children,
}: {
    label: string;
    children: ReactNode;
}) {
    return (
        <div className="flex flex-col gap-1">
            <dt className="text-label font-bold text-muted first-letter:uppercase">
                {label}
            </dt>
            <dd className="font-display text-heading font-extrabold">
                {children}
            </dd>
        </div>
    );
}

export function PeriodStat({
    reading,
    onEditDates,
}: {
    reading: ReadingHistory;
    onEditDates: () => void;
}) {
    const { t, shortDate } = useTranslation();

    return (
        <PanelStat label={t('Período')}>
            <span className="flex flex-wrap items-baseline gap-2.5">
                <span className="font-mono text-body">
                    {reading.started_at ? shortDate(reading.started_at) : '—'}
                    {' → '}
                    {reading.finished_at ? shortDate(reading.finished_at) : '—'}
                </span>
                <Button variant="text" size="sm" onClick={onEditDates}>
                    {t('Editar datas')}
                </Button>
            </span>
        </PanelStat>
    );
}

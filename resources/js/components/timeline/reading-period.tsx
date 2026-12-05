import { useTranslation } from '@/hooks/use-translation';
import { isOngoing } from '@/lib/timeline';
import { cn } from '@/lib/utils';
import type { TimelineReading } from '@/types';

export function ReadingPeriod({ reading }: { reading: TimelineReading }) {
    const { t, shortDate } = useTranslation();
    const isLive = isOngoing(reading);

    return (
        <span className="flex items-baseline gap-2 font-mono text-caption font-medium whitespace-nowrap">
            <span>{shortDate(reading.started_at)}</span>
            <span className="text-accent">→</span>
            <span className={cn(isLive && 'text-link')}>
                {isLive || !reading.finished_at
                    ? t('hoje')
                    : shortDate(reading.finished_at)}
            </span>
        </span>
    );
}

import { Link } from '@inertiajs/react';
import { heatClass } from '@/components/heat-map';
import { ProgressBar } from '@/components/reading-progress';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { show as showLiveSession } from '@/routes/live-session';
import type { SidebarReading } from '@/types';

export function SidebarReadingCard({
    reading,
    hasLiveSession,
}: {
    reading: SidebarReading;
    hasLiveSession: boolean;
}) {
    const { t, plural } = useTranslation();

    const card = (
        <div className="mb-2 flex flex-col gap-2 rounded-sm bg-surface p-3 inset-ring inset-ring-border">
            <span
                className={cn('section-label', hasLiveSession && 'text-accent')}
            >
                {hasLiveSession ? t('sessão em andamento') : t('lendo agora')}
            </span>
            <span className="truncate text-caption font-bold">
                {reading.title}
            </span>
            <ProgressBar percent={reading.percent} className="h-1" />
            {reading.streak > 0 && (
                <div className="flex items-center gap-1">
                    {reading.week.map((level, index) => (
                        <span
                            key={index}
                            aria-label={t('nível :level', { level })}
                            className={cn(
                                'size-3 rounded-tile',
                                heatClass(level),
                            )}
                        />
                    ))}
                    <span className="ml-1.5 text-label text-secondary">
                        {plural(reading.streak, 'dia', 'dias')}
                    </span>
                </div>
            )}
        </div>
    );

    return hasLiveSession ? (
        <Link href={showLiveSession.url()} className="block">
            {card}
        </Link>
    ) : (
        card
    );
}

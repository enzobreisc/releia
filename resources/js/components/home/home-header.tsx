import { Chip } from '@/components/form';
import { LiveSessionPill } from '@/components/live-session-pill';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';
import type { HomeLiveSession } from '@/types';

export function HomeHeader({
    readerName,
    streak,
    liveSession,
}: {
    readerName: string | null;
    streak: number;
    liveSession: HomeLiveSession | null;
}) {
    const { t, plural, dayLabel } = useTranslation();
    const hello = t(greeting(new Date().getHours()));

    return (
        <header className="flex flex-wrap items-end justify-between gap-4">
            <div className="flex flex-col gap-2">
                <span className="section-label">{dayLabel(new Date())}</span>
                <h1 className="font-display text-heading font-bold">
                    {readerName ? `${hello}, ${readerName}` : hello}
                </h1>
            </div>
            <div className="flex flex-wrap items-center gap-3">
                {liveSession && <LiveSessionPill session={liveSession} />}
                {streak > 0 && (
                    <Chip tone="accent">
                        {plural(streak, 'dia seguido', 'dias seguidos')}
                    </Chip>
                )}
            </div>
        </header>
    );
}

function greeting(hour: number): TranslationKey {
    if (hour >= 5 && hour < 12) {
        return 'Bom dia';
    }

    return hour >= 12 && hour < 18 ? 'Boa tarde' : 'Boa noite';
}

import { Link } from '@inertiajs/react';
import { Chip, buttonClass } from '@/components/form';
import { useElapsed } from '@/hooks/use-elapsed';
import { useTranslation } from '@/hooks/use-translation';
import { formatStopwatch } from '@/lib/session';
import { cn } from '@/lib/utils';
import { show } from '@/routes/live-session';
import type { HomeLiveSession } from '@/types';

export function LiveSessionPill({ session }: { session: HomeLiveSession }) {
    const { t } = useTranslation();
    const seconds = useElapsed(session.timer);
    const { paused, page } = session.timer;

    return (
        <Link
            href={show.url()}
            aria-label={t('Abrir a sessão em andamento')}
            className={buttonClass({
                variant: 'secondary',
                className: 'gap-3 pr-1.5 pl-4',
            })}
        >
            <span
                className={cn(
                    'flex items-center gap-1.75 section-label',
                    paused ? 'text-secondary' : 'text-accent',
                )}
            >
                <span
                    className={cn(
                        'size-1.5 rounded-full bg-current',
                        !paused && 'animate-pulse',
                    )}
                />
                {paused ? t('pausada') : t('lendo')}
            </span>
            <span className="font-mono text-body font-medium tabular-nums">
                {formatStopwatch(seconds)}
            </span>
            <span className="hidden max-w-48 truncate text-caption font-bold text-secondary sm:block">
                {session.title}{' '}
                <span className="font-normal text-muted">
                    {t('p. :page', { page })}
                </span>
            </span>
            <Chip tone="accent">{t('Abrir')}</Chip>
        </Link>
    );
}

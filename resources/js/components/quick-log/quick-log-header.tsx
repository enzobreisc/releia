import { Link } from '@inertiajs/react';
import { buttonClass, Chip } from '@/components/form';
import { PlusIcon } from '@/components/icons';
import { useTranslation } from '@/hooks/use-translation';
import { home } from '@/routes';
import { SCAN_SHORTCUT_URL } from '@/components/quick-log-add/constants';
import { formatShortcut } from './format-shortcut';
import type { QuickLogView } from './quick-log-view';

export function QuickLogHeader({
    view,
    native,
    shortcut,
    dailyGoal,
    minutes,
}: {
    view: QuickLogView;
    native: boolean;
    shortcut: string;
    dailyGoal: number | null;
    minutes: number;
}) {
    const { t } = useTranslation();
    const titles: Record<QuickLogView['state'], string> = {
        finished: t('Leitura do dia'),
        done: t('Registrar leitura'),
        empty: t('Registrar leitura'),
        idle: t('Registrar leitura'),
        running: t('Sessão de leitura'),
        finishing: t('Sessão terminada'),
    };
    const isRunning = view.state === 'running';
    const isFinishing = view.state === 'finishing';

    return (
        <header className="flex items-start justify-between gap-3">
            <div className="flex min-w-0 flex-wrap items-center gap-x-2.5 gap-y-1">
                <h1 className="font-display text-title font-extrabold in-data-mobile:text-heading">
                    {titles[view.state]}
                </h1>
                {isRunning && dailyGoal !== null && (
                    <Chip tone="accent">
                        {t('meta de :pages pág.', { pages: dailyGoal })}
                    </Chip>
                )}
            </div>
            <div className="flex shrink-0 items-center gap-3">
                {isFinishing && (
                    <span className="text-caption text-muted in-data-mobile:text-body">
                        {t(':minutes min', { minutes })}
                    </span>
                )}
                {native && !isFinishing && (
                    <span className="text-label whitespace-nowrap text-muted">
                        {t(':shortcut abre isto', {
                            shortcut: formatShortcut(shortcut),
                        })}
                    </span>
                )}
                {!native && (
                    <>
                        <a
                            href={SCAN_SHORTCUT_URL}
                            className={buttonClass({
                                variant: 'secondary',
                                size: 'md',
                                className: 'min-h-11 gap-1.5',
                            })}
                        >
                            <PlusIcon width={14} height={14} />
                            {t('Livro')}
                        </a>
                        <Link
                            href={home.url()}
                            className="py-2 text-body font-bold text-link"
                        >
                            {t('Fechar')}
                        </Link>
                    </>
                )}
            </div>
        </header>
    );
}

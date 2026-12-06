import { Head, usePage } from '@inertiajs/react';
import { BookPicker } from '@/components/quick-log/book-picker';
import { WIDGET_REFRESH_URL } from '@/components/quick-log/constants';
import { QuickLogHeader } from '@/components/quick-log/quick-log-header';
import { QuickLogPhase } from '@/components/quick-log/quick-log-phase';
import type { QuickLogProps } from '@/components/quick-log/types';
import { WeekCard } from '@/components/quick-log/week-card';
import { Toaster } from '@/components/toaster';
import { useElapsed } from '@/hooks/use-elapsed';
import { useQuickLogSession } from '@/hooks/use-quick-log-session';
import { useTranslation } from '@/hooks/use-translation';
import { sessionMinutes } from '@/lib/session';

/**
 * The day's reading, shown in the menu bar window (360×560) and on the phone
 * (data-mobile). It does not use the layout with a sidebar: app.tsx skips it.
 */
export default function QuickLog({
    readings,
    today_pages,
    daily_goal,
    available,
    timer,
    week,
    streak,
    shortcut,
    saved,
}: QuickLogProps) {
    const { t } = useTranslation();
    const { native } = usePage().props;
    const session = useQuickLogSession({ readings, timer, saved });
    const minutes = sessionMinutes(useElapsed(timer));
    const { view } = session;
    // The running timer needs the whole 360×560 window, so the week card waits for the other states.
    const showsWeek = native && view.state !== 'running';

    return (
        <div
            data-mobile={native ? undefined : ''}
            className="flex h-dvh flex-col gap-4.5 overflow-hidden bg-bg px-5 pt-[max(1.25rem,env(safe-area-inset-top))] pb-[max(1.25rem,env(safe-area-inset-bottom))] text-text select-none data-mobile:gap-6"
        >
            <Head title={t('Leitura do dia')} />

            <QuickLogHeader
                view={view}
                native={native}
                shortcut={shortcut}
                dailyGoal={daily_goal}
                minutes={minutes}
            />

            {showsWeek && <WeekCard week={week} streak={streak} />}

            {view.state === 'idle' && (
                <BookPicker
                    readings={readings}
                    available={available}
                    selected={view.book}
                    todayPages={today_pages}
                    onSelect={session.selectBook}
                />
            )}

            <QuickLogPhase
                view={view}
                available={available}
                onStartFinishing={session.startFinishing}
                onCancelFinishing={session.cancelFinishing}
                onCloseSummary={session.closeSummary}
            />

            {!native && (
                <a
                    href={WIDGET_REFRESH_URL}
                    className="self-center py-1 text-label font-bold text-link"
                >
                    {t('atualizar widget')}
                </a>
            )}

            <Toaster variant="bar" />
        </div>
    );
}

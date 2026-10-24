import { Link } from '@inertiajs/react';
import { useDaySessions } from '@/hooks/use-day-sessions';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { show as showBook } from '@/routes/books';
import type { DaySession } from '@/types';

/**
 * Sessions of a day picked on a heat map. Book titles link to the book page,
 * except in the menu bar window, where navigating away would replace the widget.
 */
export function DaySessions({
    date,
    linkBooks = true,
    className,
}: {
    date: string;
    linkBooks?: boolean;
    className?: string;
}) {
    const { t } = useTranslation();
    const state = useDaySessions(date);

    if (state.status === 'loading' || state.status === 'idle') {
        return (
            <p className={cn('font-mono text-xs text-faint', className)}>
                {t('Carregando sessões…')}
            </p>
        );
    }

    if (state.status === 'failed') {
        return (
            <p className={cn('text-xs font-semibold text-danger', className)}>
                {t('Não foi possível carregar as sessões.')}
            </p>
        );
    }

    if (state.sessions.length === 0) {
        return (
            <p className={cn('font-mono text-xs text-faint', className)}>
                {t('sem leitura')}
            </p>
        );
    }

    return (
        <ul className={cn('flex flex-col gap-1.5', className)}>
            {state.sessions.map((session) => (
                <DaySessionRow
                    key={session.id}
                    session={session}
                    linkBook={linkBooks}
                />
            ))}
        </ul>
    );
}

function DaySessionRow({
    session,
    linkBook,
}: {
    session: DaySession;
    linkBook: boolean;
}) {
    const { t } = useTranslation();
    const details = [
        t('p. :page', {
            page: `${session.page_from} → ${session.page_to}`,
        }),
        t('+:pages págs', { pages: session.pages }),
        ...(session.minutes === null
            ? []
            : [t(':minutes min', { minutes: session.minutes })]),
    ];

    return (
        <li className="flex flex-col gap-0.5 font-mono text-xs">
            {linkBook ? (
                <Link
                    href={showBook.url(session.book_id)}
                    className="truncate font-sans text-[13px] font-bold text-text hover:underline"
                >
                    {session.title}
                </Link>
            ) : (
                <span className="truncate font-sans text-[13px] font-bold text-text">
                    {session.title}
                </span>
            )}
            <span className="text-secondary">
                <span className="text-accent">{session.hash}</span> ·{' '}
                {details.join(' · ')}
            </span>
        </li>
    );
}

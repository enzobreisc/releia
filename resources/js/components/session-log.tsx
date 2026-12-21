import { router } from '@inertiajs/react';
import { useState } from 'react';
import { cardClass } from '@/components/card';
import { SessionEditDialog } from '@/components/session-edit-dialog';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/sessions';
import type { ReadingSession } from '@/types';

export function SessionLog({
    sessions,
    emptyText,
    readOnly = false,
}: {
    sessions: ReadingSession[];
    emptyText?: string;
    /** Old readings (Readings tab): view only. */
    readOnly?: boolean;
}) {
    const { t } = useTranslation();
    const [editingSession, setEditingSession] = useState<ReadingSession | null>(
        null,
    );

    if (sessions.length === 0) {
        return (
            <p
                className={cardClass(
                    'px-5 py-5.5 text-body font-semibold text-muted',
                )}
            >
                {emptyText ??
                    t(
                        'Nenhuma sessão ainda. Registre a página em que você parou.',
                    )}
            </p>
        );
    }

    return (
        <>
            <ol className={cardClass('flex flex-col overflow-hidden')}>
                {sessions.map((session) => (
                    <SessionRow
                        key={session.id}
                        session={session}
                        readOnly={readOnly}
                        onEdit={() => setEditingSession(session)}
                    />
                ))}
            </ol>
            {editingSession && (
                <SessionEditDialog
                    session={editingSession}
                    onClose={() => setEditingSession(null)}
                />
            )}
        </>
    );
}

function SessionRow({
    session,
    readOnly,
    onEdit,
}: {
    session: ReadingSession;
    readOnly: boolean;
    onEdit: () => void;
}) {
    const { t, shortDate, number } = useTranslation();

    // Deletes right away: the notice offers undo (session and page come back).
    function remove() {
        router.delete(destroy(session.id).url, { preserveScroll: true });
    }

    return (
        <li className="grid grid-cols-[minmax(70px,1fr)_minmax(90px,1.2fr)_minmax(50px,0.7fr)_minmax(60px,0.8fr)_auto] items-center gap-3.5 border-b border-border px-5 py-3.5 font-mono text-caption last:border-b-0 max-sm:grid-cols-2">
            <span className="font-sans text-body font-bold">
                {shortDate(session.read_on)}
            </span>
            <span className="text-muted">
                {t('p. :page', {
                    page: `${session.page_from} → ${session.page_to}`,
                })}
            </span>
            <span className="text-link">
                +{number(session.pages)}
                {session.is_reread && (
                    <span className="ml-1.5 text-muted">{t('releitura')}</span>
                )}
            </span>
            <span className="text-muted">
                {session.minutes === null
                    ? '—'
                    : t(':minutes min', { minutes: session.minutes })}
                {session.started_at !== null && session.ended_at !== null && (
                    <span className="ml-1.5">
                        {session.started_at}–{session.ended_at}
                    </span>
                )}
            </span>
            {!readOnly && (
                <span className="flex gap-4 font-sans text-caption font-semibold">
                    <button
                        type="button"
                        onClick={onEdit}
                        className="text-secondary hover:text-text"
                    >
                        {t('editar')}
                    </button>
                    <button
                        type="button"
                        onClick={remove}
                        className="text-secondary hover:text-danger"
                    >
                        {t('remover')}
                    </button>
                </span>
            )}
        </li>
    );
}

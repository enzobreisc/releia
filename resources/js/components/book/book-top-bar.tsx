import { PageTrail } from '@/components/page-trail';
import type { Status } from '@/components/status';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';
import { index as libraryIndex } from '@/routes/library';
import type { ReadingHistory } from '@/types';

export function BookTopBar({
    title,
    status,
    current,
}: {
    title: string;
    status: Status;
    current: ReadingHistory | null;
}) {
    const { t, shortDate } = useTranslation();
    const statusNote = statusNoteOf(status, current);

    return (
        <div className="flex flex-wrap justify-between gap-3 text-caption font-semibold">
            <PageTrail
                parentLabel={t('Biblioteca')}
                parentHref={libraryIndex.url()}
                current={title}
            />
            {statusNote && (
                <span className="text-muted">
                    {t(statusNote.label, {
                        date: shortDate(statusNote.date),
                    })}
                </span>
            )}
        </div>
    );
}

type StatusNote = { label: TranslationKey; date: string };

function statusNoteOf(
    status: Status,
    current: ReadingHistory | null,
): StatusNote | null {
    if (!current) {
        return null;
    }

    if (status === 'reading' && current.started_at) {
        return { label: 'Lendo desde :date', date: current.started_at };
    }

    if (status === 'read' && current.finished_at) {
        return { label: 'Lido em :date', date: current.finished_at };
    }

    if (status === 'abandoned' && current.finished_at) {
        return { label: 'Abandonado em :date', date: current.finished_at };
    }

    return null;
}

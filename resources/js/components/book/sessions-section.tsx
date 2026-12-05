import { useState } from 'react';
import { BookSection } from '@/components/book/book-section';
import { RECENT_SESSIONS_COUNT } from '@/components/book/constants';
import { Button } from '@/components/form';
import { SessionLog } from '@/components/session-log';
import { useTranslation } from '@/hooks/use-translation';
import type { ReadingSession } from '@/types';

export function SessionsSection({
    sessions,
    emptyText,
}: {
    sessions: ReadingSession[];
    emptyText?: string;
}) {
    const { t } = useTranslation();
    const [expanded, setExpanded] = useState(false);
    const hasMore = !expanded && sessions.length > RECENT_SESSIONS_COUNT;

    return (
        <BookSection id="sessions" title={t('Sessões')}>
            <SessionLog
                sessions={
                    expanded
                        ? sessions
                        : sessions.slice(0, RECENT_SESSIONS_COUNT)
                }
                emptyText={emptyText}
            />
            {hasMore && (
                <Button
                    variant="text"
                    size="sm"
                    onClick={() => setExpanded(true)}
                    className="self-start"
                >
                    {t('Ver as :count sessões', { count: sessions.length })}
                </Button>
            )}
        </BookSection>
    );
}

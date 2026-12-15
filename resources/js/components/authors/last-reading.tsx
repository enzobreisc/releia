import { StatusBadge, STATUS_LABELS, isStatus } from '@/components/status';
import { useTranslation } from '@/hooks/use-translation';
import type { AuthorIndexEntry } from '@/types';

export function LastReading({ author }: { author: AuthorIndexEntry }) {
    const { t, shortDate } = useTranslation();

    if (author.last_finished_title === null) {
        return isStatus(author.status) ? (
            <span className="flex">
                <StatusBadge
                    status={author.status}
                    label={t(STATUS_LABELS[author.status])}
                />
            </span>
        ) : null;
    }

    return (
        <span className="flex min-w-0 flex-col gap-0.5">
            <span className="text-body font-semibold">
                {author.last_finished_title}
            </span>
            {author.last_finished_on !== null && (
                <span className="font-mono text-label text-muted tabular-nums">
                    {shortDate(author.last_finished_on)}
                </span>
            )}
        </span>
    );
}

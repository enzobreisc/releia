import { AbandonedPanel } from '@/components/book/panel/abandoned-panel';
import { PlannedPanel } from '@/components/book/panel/planned-panel';
import { ReadPanel } from '@/components/book/panel/read-panel';
import { ReadingPanel } from '@/components/book/panel/reading-panel';
import type { Status } from '@/components/status';
import type { BookDetail, ReadingHistory, ReadingProgress } from '@/types';

export function BookPanel({
    book,
    status,
    progress,
    current,
    previous,
    number,
    queuePosition,
    onRate,
    onEditDates,
}: {
    book: BookDetail;
    status: Status;
    progress: ReadingProgress | null;
    current: ReadingHistory | null;
    previous: ReadingHistory | null;
    number: number;
    queuePosition: number | null;
    onRate: (rating: number | null) => void;
    onEditDates: () => void;
}) {
    if (status === 'want_to_read') {
        return (
            <PlannedPanel
                number={number}
                progress={progress}
                queuePosition={queuePosition}
            />
        );
    }

    if (!current) {
        return null;
    }

    if (status === 'reading' && progress) {
        return (
            <ReadingPanel
                book={book}
                progress={progress}
                reading={current}
                previous={previous}
                onEditDates={onEditDates}
            />
        );
    }

    if (status === 'read') {
        return (
            <ReadPanel
                reading={current}
                pages={book.pages}
                onRate={onRate}
                onEditDates={onEditDates}
            />
        );
    }

    if (status === 'abandoned') {
        return (
            <AbandonedPanel
                book={book}
                reading={current}
                onRate={onRate}
                onEditDates={onEditDates}
            />
        );
    }

    return null;
}

import { Link } from '@inertiajs/react';
import { BookMenu } from '@/components/book/book-menu';
import { FIRST_READING_NUMBER } from '@/components/book/constants';
import { StatusMenu } from '@/components/book/status-menu';
import { Button, buttonClass } from '@/components/form';
import { QueueButton } from '@/components/queue-button';
import type { Status } from '@/components/status';
import type { DialogState } from '@/hooks/use-book-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import type { ReadingActions } from '@/lib/reading-actions';
import { index as assistantIndex } from '@/routes/assistant';
import type { BookDetail, ReadingHistory } from '@/types';

export function StatusActions({
    book,
    status,
    current,
    queuePosition,
    canMoveToShopping,
    actions,
    onOpenDialog,
    onEdit,
}: {
    book: BookDetail;
    status: Status;
    current: ReadingHistory | null;
    queuePosition: number | null;
    canMoveToShopping: boolean;
    actions: ReadingActions;
    onOpenDialog: (dialog: DialogState) => void;
    onEdit: () => void;
}) {
    const { t } = useTranslation();
    const number = current?.number ?? FIRST_READING_NUMBER;

    return (
        <div className="flex flex-wrap items-center gap-3">
            {status !== 'reading' && (
                <Button size="lg" onClick={actions.primaryAction.run}>
                    {t(actions.primaryAction.label)}
                </Button>
            )}
            <StatusMenu
                status={status}
                number={number}
                onPick={actions.pickStatus}
            />
            {status === 'want_to_read' && (
                <QueueButton
                    bookId={book.id}
                    position={queuePosition}
                    className="h-12 max-md:flex-1"
                />
            )}
            <Link
                href={assistantIndex.url({ query: { book: book.id } })}
                className={buttonClass({
                    variant: 'secondary',
                    size: 'lg',
                    className: 'max-md:flex-1',
                })}
            >
                {t('Perguntar ao assistente')}
            </Link>
            <BookMenu
                bookId={book.id}
                hasSpine={book.spine_url !== null}
                status={status}
                current={current}
                canMoveToShopping={canMoveToShopping}
                onOpenDialog={onOpenDialog}
                onEdit={onEdit}
            />
        </div>
    );
}

import { BookCover } from '@/components/book-cover';
import type { QueueOrder } from '@/hooks/use-queue-order';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { positionLabel } from '@/lib/queue';
import type { QueueEntry } from '@/types/queue';
import { queueFinish, queueVolume } from './queue-meta';
import { RemoveFromQueueButton } from './remove-button';
import { ReorderHandle } from './reorder-handle';

export function UpNextRow({
    item,
    index,
    order,
}: {
    item: QueueEntry;
    index: number;
    order: QueueOrder;
}) {
    const translator = useTranslation();
    const { t } = translator;
    const queueItemId = item.queue_item_id;
    const position = positionLabel(index + 1);
    const finish = queueFinish(item, translator);

    return (
        <li
            draggable={order.armedId === queueItemId}
            onDragStart={(event) => order.startDrag(queueItemId, event)}
            onDragOver={(event) => event.preventDefault()}
            onDrop={(event) => {
                event.preventDefault();
                order.dropAt(index);
            }}
            onDragEnd={order.release}
            className={cn(
                'flex flex-wrap items-center gap-4 border-t border-border py-3.5 first:border-t-0',
                order.draggedId === queueItemId && 'opacity-50',
            )}
        >
            <ReorderHandle
                title={item.title}
                position={position}
                handleRef={order.handleRef(queueItemId)}
                onPress={() => order.arm(queueItemId)}
                onMove={(delta) => order.moveByKeyboard(queueItemId, delta)}
            />
            <span className="w-7 font-mono text-caption text-faint">
                {position}
            </span>
            <BookCover
                src={item.cover_url}
                title={item.title}
                author={item.authors}
                className="w-9"
            />
            <span className="flex min-w-0 flex-[1_1_200px] flex-col gap-0.5">
                <span className="truncate text-body font-extrabold">
                    {item.title}
                </span>
                <span className="truncate text-caption font-medium text-muted">
                    {item.authors || t('Autor desconhecido')}
                </span>
            </span>
            <span className="flex flex-col gap-0.5 text-caption text-muted">
                <span>{queueVolume(item, translator)}</span>
                {finish && <span>{finish}</span>}
            </span>
            <RemoveFromQueueButton queueItemId={queueItemId} />
        </li>
    );
}

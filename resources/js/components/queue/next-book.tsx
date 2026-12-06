import { router } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { Button } from '@/components/form';
import { DisplayTitle, SectionTitle } from '@/components/page-header';
import type { QueueOrder } from '@/hooks/use-queue-order';
import { useTranslation } from '@/hooks/use-translation';
import { FIRST_INDEX, positionLabel } from '@/lib/queue';
import { start as startBook } from '@/routes/books';
import type { QueueEntry } from '@/types/queue';
import { queueMeta } from './queue-meta';
import { RemoveFromQueueButton } from './remove-button';
import { ReorderHandle } from './reorder-handle';

export function NextBook({
    item,
    order,
}: {
    item: QueueEntry;
    order: QueueOrder;
}) {
    const translator = useTranslation();
    const { t } = translator;

    return (
        <section
            aria-label={t('Próximo')}
            draggable={order.armedId === item.queue_item_id}
            onDragStart={(event) => order.startDrag(item.queue_item_id, event)}
            onDragOver={(event) => event.preventDefault()}
            onDrop={(event) => {
                event.preventDefault();
                order.dropAt(FIRST_INDEX);
            }}
            onDragEnd={order.release}
            className="flex flex-wrap items-end gap-10"
        >
            <BookCover
                src={item.cover_url}
                title={item.title}
                author={item.authors}
                className="w-42 shadow-hero"
            />
            <div className="flex min-w-0 flex-[1_1_320px] flex-col gap-3.5 pb-1">
                <div className="flex items-center gap-3">
                    <ReorderHandle
                        title={item.title}
                        position={positionLabel(FIRST_INDEX + 1)}
                        handleRef={order.handleRef(item.queue_item_id)}
                        onPress={() => order.arm(item.queue_item_id)}
                        onMove={(delta) =>
                            order.moveByKeyboard(item.queue_item_id, delta)
                        }
                    />
                    <span className="font-mono text-caption text-faint">
                        {positionLabel(FIRST_INDEX + 1)}
                    </span>
                    <SectionTitle>{t('Próximo')}</SectionTitle>
                </div>
                <DisplayTitle>{item.title}</DisplayTitle>
                <p className="font-display text-title font-semibold text-secondary">
                    {item.authors || t('Autor desconhecido')}
                </p>
                <p className="text-caption text-muted">
                    {queueMeta(item, translator)}
                </p>
                <div className="flex items-center gap-4">
                    <Button
                        size="lg"
                        onClick={() => router.post(startBook.url(item.id))}
                    >
                        {t('Começar leitura')}
                    </Button>
                    <RemoveFromQueueButton queueItemId={item.queue_item_id} />
                </div>
            </div>
        </section>
    );
}

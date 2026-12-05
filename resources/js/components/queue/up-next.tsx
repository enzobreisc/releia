import type { QueueOrder } from '@/hooks/use-queue-order';
import { FIRST_INDEX } from '@/lib/queue';
import { SectionTitle } from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import type { QueueEntry } from '@/types/queue';
import { UpNextRow } from './up-next-row';

export function UpNext({
    items,
    order,
}: {
    items: QueueEntry[];
    order: QueueOrder;
}) {
    const { t } = useTranslation();
    const upcoming = items.slice(FIRST_INDEX + 1);

    if (upcoming.length === 0) {
        return null;
    }

    return (
        <section className="flex flex-col gap-2">
            <div className="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                <SectionTitle>
                    {t('Depois · :count', { count: upcoming.length })}
                </SectionTitle>
                {items.length > 1 && (
                    <p className="text-caption text-muted">
                        {t(
                            'Arraste pela alça ou use as setas do teclado para reordenar',
                        )}
                    </p>
                )}
            </div>
            <ol className="flex flex-col">
                {upcoming.map((item, offset) => (
                    <UpNextRow
                        key={item.queue_item_id}
                        item={item}
                        index={offset + FIRST_INDEX + 1}
                        order={order}
                    />
                ))}
            </ol>
        </section>
    );
}

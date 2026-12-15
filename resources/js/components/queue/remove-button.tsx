import { router } from '@inertiajs/react';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { destroy as destroyQueueItem } from '@/routes/queue';

export function RemoveFromQueueButton({
    queueItemId,
}: {
    queueItemId: number;
}) {
    const { t } = useTranslation();

    return (
        <Button
            variant="text"
            size="sm"
            className="text-muted hover:text-text"
            onClick={() =>
                router.delete(destroyQueueItem.url(queueItemId), {
                    preserveScroll: true,
                })
            }
        >
            {t('Remover da fila')}
        </Button>
    );
}

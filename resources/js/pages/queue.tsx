import { useRef } from 'react';
import { Button } from '@/components/form';
import { EmptyQueue } from '@/components/queue/empty-queue';
import { LibrarySearch } from '@/components/queue/library-search';
import { NextBook } from '@/components/queue/next-book';
import { PaceNumbers } from '@/components/queue/pace-numbers';
import { UpNext } from '@/components/queue/up-next';
import { PageHeader } from '@/components/page-header';
import { useQueueOrder } from '@/hooks/use-queue-order';
import { useTranslation } from '@/hooks/use-translation';
import type { Pace, QueueCandidate, QueueEntry } from '@/types/queue';

type QueueProps = {
    queue: QueueEntry[];
    pace: Pace;
    available: QueueCandidate[];
};

export default function Queue({ queue, pace, available }: QueueProps) {
    const { t, plural } = useTranslation();
    const order = useQueueOrder(queue);
    const { items } = order;
    const searchRef = useRef<HTMLInputElement>(null);

    function focusSearch() {
        searchRef.current?.scrollIntoView({ block: 'center' });
        searchRef.current?.focus();
    }

    return (
        <div className="flex flex-col gap-8">
            <PageHeader
                label={t('Próximas leituras')}
                title={t('Fila')}
                description={plural(
                    items.length,
                    'livro na fila',
                    'livros na fila',
                )}
                actions={
                    available.length > 0 && (
                        <Button variant="secondary" onClick={focusSearch}>
                            {t('Adicionar à fila')}
                        </Button>
                    )
                }
            />

            {items.length === 0 && <EmptyQueue />}

            {items.length > 0 && <PaceNumbers pace={pace} items={items} />}

            {items[0] && <NextBook item={items[0]} order={order} />}

            <UpNext items={items} order={order} />

            {available.length > 0 && (
                <LibrarySearch candidates={available} inputRef={searchRef} />
            )}
        </div>
    );
}

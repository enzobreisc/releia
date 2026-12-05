import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { DragEvent, Ref } from 'react';
import { FIRST_INDEX, moveItem } from '@/lib/queue';
import { reorder } from '@/routes/queue';
import type { QueueEntry } from '@/types/queue';

export function useQueueOrder(queue: QueueEntry[]) {
    const [items, setItems] = useState(queue);
    const [armedId, setArmedId] = useState<number | null>(null);
    const [draggedId, setDraggedId] = useState<number | null>(null);
    const handles = useRef(new Map<number, HTMLButtonElement>());
    const focusAfterMove = useRef<number | null>(null);

    useEffect(() => setItems(queue), [queue]);

    useEffect(() => {
        const release = () => setArmedId(null);

        document.addEventListener('mouseup', release);

        return () => document.removeEventListener('mouseup', release);
    }, []);

    useEffect(() => {
        const id = focusAfterMove.current;

        if (id === null) {
            return;
        }

        focusAfterMove.current = null;
        handles.current.get(id)?.focus();
    }, [items]);

    /** Optimistic: the order changes on screen and is saved afterwards; if the server refuses, it reloads. */
    function commit(next: QueueEntry[]) {
        setItems(next);
        router.patch(
            reorder.url(),
            { ids: next.map((item) => item.queue_item_id) },
            {
                preserveScroll: true,
                onError: () => router.reload({ only: ['queue'] }),
            },
        );
    }

    function indexOf(queueItemId: number): number {
        return items.findIndex((item) => item.queue_item_id === queueItemId);
    }

    function moveTo(queueItemId: number, targetIndex: number) {
        const fromIndex = indexOf(queueItemId);

        if (fromIndex === -1 || fromIndex === targetIndex) {
            return;
        }

        commit(moveItem(items, fromIndex, targetIndex));
    }

    function moveByKeyboard(queueItemId: number, delta: number) {
        const fromIndex = indexOf(queueItemId);
        const targetIndex = fromIndex + delta;

        if (
            fromIndex === -1 ||
            targetIndex < FIRST_INDEX ||
            targetIndex >= items.length
        ) {
            return;
        }

        focusAfterMove.current = queueItemId;
        commit(moveItem(items, fromIndex, targetIndex));
    }

    function startDrag(queueItemId: number, event: DragEvent<HTMLElement>) {
        // Firefox starts a drag only when some data is set on it.
        event.dataTransfer.setData('text/plain', '');
        setDraggedId(queueItemId);
    }

    function release() {
        setDraggedId(null);
        setArmedId(null);
    }

    function dropAt(targetIndex: number) {
        if (draggedId !== null) {
            moveTo(draggedId, targetIndex);
        }

        release();
    }

    function handleRef(queueItemId: number): Ref<HTMLButtonElement> {
        return (element) => {
            if (element === null) {
                handles.current.delete(queueItemId);

                return;
            }

            handles.current.set(queueItemId, element);
        };
    }

    return {
        items,
        armedId,
        draggedId,
        arm: setArmedId,
        startDrag,
        release,
        dropAt,
        moveByKeyboard,
        handleRef,
    };
}

export type QueueOrder = ReturnType<typeof useQueueOrder>;

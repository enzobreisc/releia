import type { QueueItemRow } from '../state/types';
import type { ReadModel } from './read-model';

export function nextInQueue(model: ReadModel): QueueItemRow | null {
    return model.queueItems[0] ?? null;
}

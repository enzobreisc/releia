import type { ReadingSummary } from '@/types';
import type { Saved, Timer } from './types';

export type QuickLogView =
    | { state: 'finished'; saved: Saved }
    | { state: 'done'; saved: Saved }
    | { state: 'empty' }
    | { state: 'idle'; book: ReadingSummary }
    | { state: 'running'; book: ReadingSummary; timer: Timer }
    | { state: 'finishing'; book: ReadingSummary; timer: Timer };

export function quickLogViewOf({
    done,
    selected,
    timer,
    finishing,
}: {
    done: Saved | null;
    selected: ReadingSummary | null;
    timer: Timer | null;
    finishing: boolean;
}): QuickLogView {
    if (done) {
        return done.finished
            ? { state: 'finished', saved: done }
            : { state: 'done', saved: done };
    }

    if (selected === null) {
        return { state: 'empty' };
    }

    if (timer === null) {
        return { state: 'idle', book: selected };
    }

    return finishing
        ? { state: 'finishing', book: selected, timer }
        : { state: 'running', book: selected, timer };
}

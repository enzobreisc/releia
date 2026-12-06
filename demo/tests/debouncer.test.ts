import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import { createDebouncer } from '@/lib/debouncer';

const DELAY_MS = 250;

describe('createDebouncer', () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('runs the scheduled action once the delay has passed', () => {
        const action = vi.fn();
        createDebouncer(DELAY_MS).schedule(action);

        vi.advanceTimersByTime(DELAY_MS - 1);
        expect(action).not.toHaveBeenCalled();

        vi.advanceTimersByTime(1);
        expect(action).toHaveBeenCalledTimes(1);
    });

    it('replaces a pending action when scheduling again', () => {
        const first = vi.fn();
        const second = vi.fn();
        const debouncer = createDebouncer(DELAY_MS);

        debouncer.schedule(first);
        debouncer.schedule(second);
        vi.advanceTimersByTime(DELAY_MS);

        expect(first).not.toHaveBeenCalled();
        expect(second).toHaveBeenCalledTimes(1);
    });

    it('drops the pending action when cancelled', () => {
        const action = vi.fn();
        const debouncer = createDebouncer(DELAY_MS);

        debouncer.schedule(action);
        debouncer.cancel();
        vi.advanceTimersByTime(DELAY_MS);

        expect(action).not.toHaveBeenCalled();
    });
});

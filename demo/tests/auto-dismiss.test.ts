import { describe, expect, it } from 'vite-plus/test';
import { remainingAfterPause } from '@/lib/auto-dismiss';

describe('remainingAfterPause', () => {
    it('keeps the time left when the notice was paused at once', () => {
        expect(remainingAfterPause(6000, 1000, 1000)).toBe(6000);
    });

    it('subtracts the time spent before the pause', () => {
        expect(remainingAfterPause(6000, 1000, 3500)).toBe(3500);
    });

    it('never goes below zero when the pause came after the time ran out', () => {
        expect(remainingAfterPause(6000, 1000, 9000)).toBe(0);
    });

    it('ignores a clock that went back', () => {
        expect(remainingAfterPause(6000, 1000, 500)).toBe(6000);
    });
});

import { afterAll, beforeEach, describe, expect, it } from 'vite-plus/test';
import { getState } from '../src/state/store';
import { resetDemoState, restoreClock, sendRequest } from './harness';

afterAll(() => {
    restoreClock();
});

function currentYear(): number {
    return new Date().getFullYear();
}

/** Moves every finished reading to the year before, so the current year has no finished books. */
function finishReadingsLastYear(): void {
    const lastYear = currentYear() - 1;

    for (const reading of getState().tables.readings) {
        if (reading.status === 'read') {
            reading.finished_at = `${lastYear}-06-01`;
        }
    }
}

function pagePropsAt(url: string): Record<string, unknown> {
    return sendRequest({ url }).page?.props ?? {};
}

describe('default year of statistics and wrapped', () => {
    beforeEach(() => {
        resetDemoState({ locale: 'en' });
    });

    it('shows the current year on statistics when it has no finished books yet', () => {
        finishReadingsLastYear();

        expect(pagePropsAt('/stats').selected).toBe(String(currentYear()));
    });

    it('shows the current year on wrapped when it has no finished books yet', () => {
        finishReadingsLastYear();

        expect(pagePropsAt('/wrapped').year).toBe(currentYear());
    });

    it('shows the year a visitor asks for on statistics', () => {
        finishReadingsLastYear();

        expect(pagePropsAt(`/stats?year=${currentYear() - 1}`).selected).toBe(
            String(currentYear() - 1),
        );
    });
});

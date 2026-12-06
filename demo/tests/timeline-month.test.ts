import { describe, expect, it } from 'vite-plus/test';
import { monthPagesTotal } from '@/lib/timeline';
import type { TimelineReading, TimelineStatus } from '@/types';

const OCTOBER = { year: 2026, month: 10 };

function reading(
    status: TimelineStatus,
    overrides: Partial<TimelineReading> = {},
): TimelineReading {
    return {
        id: 1,
        book_id: 1,
        title: 'Livro',
        authors: '',
        cover_url: null,
        pages: 300,
        rating: null,
        status,
        is_reread: false,
        started_at: '2026-09-20',
        finished_at: '2026-10-05',
        daily_pages: [
            { day: '2026-09-28', pages: 40 },
            { day: '2026-10-02', pages: 25 },
            { day: '2026-10-04', pages: 15 },
        ],
        ...overrides,
    };
}

describe('monthPagesTotal', () => {
    it('counts the full length of a finished book', () => {
        expect(monthPagesTotal([reading('read')], OCTOBER)).toBe(300);
    });

    it('counts only the pages read in the month for an abandoned book', () => {
        expect(monthPagesTotal([reading('abandoned')], OCTOBER)).toBe(40);
    });

    it('counts only the pages read in the month for a book still being read', () => {
        expect(
            monthPagesTotal(
                [reading('reading', { finished_at: null })],
                OCTOBER,
            ),
        ).toBe(40);
    });

    it('adds the finished and the partly read books of the month', () => {
        expect(
            monthPagesTotal(
                [reading('read'), reading('abandoned', { id: 2 })],
                OCTOBER,
            ),
        ).toBe(340);
    });

    it('is null when every listed book is finished without a page count', () => {
        expect(
            monthPagesTotal(
                [reading('read', { pages: null, daily_pages: [] })],
                OCTOBER,
            ),
        ).toBeNull();
    });
});

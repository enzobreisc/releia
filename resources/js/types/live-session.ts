import type { SessionReviewLimits } from '@/lib/session';

export type LiveSessionTimer = {
    start_page: number;
    /** Page where the reader is now, kept by the server so a reload does not lose it. */
    page: number;
    started_at: string;
    elapsed: number;
    paused: boolean;
    review: SessionReviewLimits;
};

export type LiveSessionDay = {
    /** Pages already saved today, across all books. */
    pages: number;
    /** Average pages on the days with reading. */
    average: number | null;
    /** Pages the reader wants to read each day, if a goal is set. */
    goal: number | null;
};

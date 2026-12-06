/** Time still to wait after a pause; the time already spent before it is not counted again. */
export function remainingAfterPause(
    remainingMs: number,
    startedAt: number,
    pausedAt: number,
): number {
    return Math.max(0, remainingMs - Math.max(0, pausedAt - startedAt));
}

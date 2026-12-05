const NEUTRAL_GROUND = 'var(--color-elevated)';

/** One hue at fixed lightness and chroma, so every publisher sits at the same depth on the night ground. */
export function spineTone(hue: number | null): string {
    if (hue === null) {
        return NEUTRAL_GROUND;
    }

    return `oklch(0.25 0.045 ${hue})`;
}

const COVER_HUES = [20, 65, 110, 160, 210, 250, 285, 340];

/** FNV-1a: the same title always lands on the same tone, on every screen. */
export function coverHue(title: string): number {
    let hash = 0x811c9dc5;

    for (const character of title) {
        hash ^= character.codePointAt(0) ?? 0;
        hash = Math.imul(hash, 0x01000193);
    }

    return COVER_HUES[(hash >>> 0) % COVER_HUES.length];
}

export function coverBackground(title: string): string {
    const hue = coverHue(title);

    return `linear-gradient(160deg, hsl(${hue} 45% 32%), hsl(${hue} 50% 14%))`;
}

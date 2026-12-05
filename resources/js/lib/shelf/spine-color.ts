import { identityFor } from './publisher-identity';
import { spineTone } from './spine-tone';
import type { SpineBook } from '@/types';

export type SpinePaint = { ground: string; ink: string };

const HEX_COLOR = /^#[0-9a-f]{6}$/i;
const LIGHT_INK = '#ffffff';
const DARK_INK = '#0e121a';
const FALLBACK_INK = 'var(--color-text)';
const CHANNEL_LINEAR_THRESHOLD = 0.03928;
const CHANNEL_LINEAR_DIVISOR = 12.92;
const CHANNEL_GAMMA_OFFSET = 0.055;
const CHANNEL_GAMMA_SCALE = 1.055;
const CHANNEL_GAMMA = 2.4;
const CONTRAST_OFFSET = 0.05;
const HEX_RADIX = 16;
const RED_SLICE: [number, number] = [1, 3];
const GREEN_SLICE: [number, number] = [3, 5];
const BLUE_SLICE: [number, number] = [5, 7];

function channelLuminance(channel: number): number {
    const normalized = channel / 255;

    return normalized <= CHANNEL_LINEAR_THRESHOLD
        ? normalized / CHANNEL_LINEAR_DIVISOR
        : ((normalized + CHANNEL_GAMMA_OFFSET) / CHANNEL_GAMMA_SCALE) **
              CHANNEL_GAMMA;
}

function luminanceOf(hex: string): number {
    const [red, green, blue] = [RED_SLICE, GREEN_SLICE, BLUE_SLICE].map(
        ([start, end]) =>
            channelLuminance(parseInt(hex.slice(start, end), HEX_RADIX)),
    );

    return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

function contrastBetween(first: number, second: number): number {
    const [lighter, darker] =
        first > second ? [first, second] : [second, first];

    return (lighter + CONTRAST_OFFSET) / (darker + CONTRAST_OFFSET);
}

/** Light or dark text, whichever contrasts more with the spine. */
function inkOn(hex: string): string {
    const luminance = luminanceOf(hex);

    return contrastBetween(luminance, luminanceOf(LIGHT_INK)) >=
        contrastBetween(luminance, luminanceOf(DARK_INK))
        ? LIGHT_INK
        : DARK_INK;
}

/** Books without a usable cover colour keep the tone of their publisher. */
export function spinePaint(book: SpineBook): SpinePaint {
    const color = book.spine_color;

    if (color && HEX_COLOR.test(color)) {
        return { ground: color, ink: inkOn(color) };
    }

    return {
        ground: spineTone(identityFor(book.publisher_key).hue),
        ink: FALLBACK_INK,
    };
}

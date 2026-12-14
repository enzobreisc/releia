import { spineSize } from '@/lib/shelf/spine-size';
import type { SpineBook } from '@/types';

export const MIN_ZOOM = 1;
export const MAX_ZOOM = 8;
export const MAX_ANGLE_DEGREES = 15;

export type Size = { width: number; height: number };
export type Point = { x: number; y: number };

/** Quarter turns plus a fine angle, applied to the photo before framing. */
export type SpineTransform = { quarterTurns: number; angle: number };

/**
 * The photo's view inside the frame. The frame is one unit tall and `ratio` units wide;
 * `zoom` multiplies the cover scale and `pan` moves the photo's centre, in frame units.
 */
export type SpineFraming = {
    transform: SpineTransform;
    zoom: number;
    pan: Point;
};

export type SpineFrame = { photo: Size; ratio: number };

/** Maps source pixels to frame units: x' = a·x + c·y + e, y' = b·x + d·y + f. */
export type Affine = {
    a: number;
    b: number;
    c: number;
    d: number;
    e: number;
    f: number;
};

export const UPRIGHT: SpineTransform = { quarterTurns: 0, angle: 0 };

export const INITIAL_FRAMING: SpineFraming = {
    transform: UPRIGHT,
    zoom: MIN_ZOOM,
    pan: { x: 0, y: 0 },
};

export function standingRatio(book: SpineBook): number {
    const size = spineSize({ ...book, is_lying_down: false }, 1);

    return size.width / size.height;
}

function clamp(value: number, min: number, max: number): number {
    return Math.min(max, Math.max(min, value));
}

function radiansOf({ quarterTurns, angle }: SpineTransform): number {
    return ((quarterTurns * 90 + angle) * Math.PI) / 180;
}

/** Frame units per source pixel at which the rotated photo just covers the frame. */
function coverScale({ photo, ratio }: SpineFrame, radians: number): number {
    const cos = Math.abs(Math.cos(radians));
    const sin = Math.abs(Math.sin(radians));

    return Math.max(
        (ratio * cos + sin) / photo.width,
        (ratio * sin + cos) / photo.height,
    );
}

function scaleOf(frame: SpineFrame, framing: SpineFraming): number {
    return framing.zoom * coverScale(frame, radiansOf(framing.transform));
}

/** Keeps the frame inside the photo: the frame's corners must stay within the photo's rotated edges. */
export function clampFraming(
    frame: SpineFrame,
    framing: SpineFraming,
): SpineFraming {
    const radians = radiansOf(framing.transform);
    const cos = Math.cos(radians);
    const sin = Math.sin(radians);
    const scale = scaleOf(frame, framing);
    const { photo, ratio } = frame;

    const reachAlongPhoto =
        (photo.width * scale - (ratio * Math.abs(cos) + Math.abs(sin))) / 2;
    const reachAcrossPhoto =
        (photo.height * scale - (ratio * Math.abs(sin) + Math.abs(cos))) / 2;

    const along = framing.pan.x * cos + framing.pan.y * sin;
    const across = -framing.pan.x * sin + framing.pan.y * cos;
    const keptAlong = clamp(along, -reachAlongPhoto, reachAlongPhoto);
    const keptAcross = clamp(across, -reachAcrossPhoto, reachAcrossPhoto);

    return {
        ...framing,
        pan: {
            x: keptAlong * cos - keptAcross * sin,
            y: keptAlong * sin + keptAcross * cos,
        },
    };
}

export function zoomFraming(
    frame: SpineFrame,
    framing: SpineFraming,
    zoom: number,
): SpineFraming {
    return clampFraming(frame, {
        ...framing,
        zoom: clamp(zoom, MIN_ZOOM, MAX_ZOOM),
    });
}

export function panFraming(
    frame: SpineFrame,
    framing: SpineFraming,
    delta: Point,
): SpineFraming {
    return clampFraming(frame, {
        ...framing,
        pan: { x: framing.pan.x + delta.x, y: framing.pan.y + delta.y },
    });
}

/** Rotates around the frame centre: the pan turns by the same angle as the photo. */
export function turnFraming(
    frame: SpineFrame,
    framing: SpineFraming,
    transform: SpineTransform,
): SpineFraming {
    const delta = radiansOf(transform) - radiansOf(framing.transform);
    const cos = Math.cos(delta);
    const sin = Math.sin(delta);
    const { pan } = framing;

    return clampFraming(frame, {
        transform,
        zoom: framing.zoom,
        pan: { x: pan.x * cos - pan.y * sin, y: pan.x * sin + pan.y * cos },
    });
}

export function photoToFrame(frame: SpineFrame, framing: SpineFraming): Affine {
    const radians = radiansOf(framing.transform);
    const scale = scaleOf(frame, framing);
    const a = scale * Math.cos(radians);
    const b = scale * Math.sin(radians);
    const halfWidth = frame.photo.width / 2;
    const halfHeight = frame.photo.height / 2;

    return {
        a,
        b,
        c: -b,
        d: a,
        e: framing.pan.x - (a * halfWidth - b * halfHeight),
        f: framing.pan.y - (b * halfWidth + a * halfHeight),
    };
}

/** The size of the frame's area in source pixels, before any output downscaling. */
export function frameSizeInSource(
    frame: SpineFrame,
    framing: SpineFraming,
): Size {
    const scale = scaleOf(frame, framing);

    return { width: frame.ratio / scale, height: 1 / scale };
}

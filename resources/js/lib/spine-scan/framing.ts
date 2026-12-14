export const STAGE_WIDTH = 4 / 3;
export const STAGE_HEIGHT = 1;
export const MAX_ZOOM = 8;
export const MAX_ANGLE_DEGREES = 15;

const INITIAL_FRAME_SHARE = 0.7;
const STAGE_CENTER: Point = { x: STAGE_WIDTH / 2, y: STAGE_HEIGHT / 2 };
const STAGE: Size = { width: STAGE_WIDTH, height: STAGE_HEIGHT };

export type Point = { x: number; y: number };
export type Size = { width: number; height: number };
export type Rect = Point & Size;

export type ResizeEdges = {
    left?: boolean;
    right?: boolean;
    top?: boolean;
    bottom?: boolean;
};

export type FrameResize = {
    edges: ResizeEdges;
    delta: Point;
    minSide: number;
};

/** Quarter turns plus a fine angle, applied to the photo before framing. */
export type SpineTransform = { quarterTurns: number; angle: number };

const UPRIGHT: SpineTransform = { quarterTurns: 0, angle: 0 };

/**
 * The photo's view on the stage, in stage units (stage height is 1).
 * `scale` is stage units per source pixel, `focus` is the source pixel at the stage center
 * and `crop` is the frame. The photo always covers the frame.
 */
export type SpineFraming = {
    transform: SpineTransform;
    scale: number;
    focus: Point;
    crop: Rect;
};

/** Maps source pixels to stage units: x' = a·x + c·y + e, y' = b·x + d·y + f. */
export type Affine = {
    a: number;
    b: number;
    c: number;
    d: number;
    e: number;
    f: number;
};

function clamp(value: number, min: number, max: number): number {
    return Math.min(max, Math.max(min, value));
}

function radiansOf({ quarterTurns, angle }: SpineTransform): number {
    return ((quarterTurns * 90 + angle) * Math.PI) / 180;
}

function rotate(point: Point, radians: number): Point {
    const cos = Math.cos(radians);
    const sin = Math.sin(radians);

    return {
        x: cos * point.x - sin * point.y,
        y: sin * point.x + cos * point.y,
    };
}

function subtract(point: Point, other: Point): Point {
    return { x: point.x - other.x, y: point.y - other.y };
}

function centerOf(rect: Rect): Point {
    return { x: rect.x + rect.width / 2, y: rect.y + rect.height / 2 };
}

/** Stage units per source pixel at which the photo, turned by `radians`, just covers `extent`. */
function coverScale(photo: Size, extent: Size, radians: number): number {
    const cos = Math.abs(Math.cos(radians));
    const sin = Math.abs(Math.sin(radians));

    return Math.max(
        (extent.width * cos + extent.height * sin) / photo.width,
        (extent.width * sin + extent.height * cos) / photo.height,
    );
}

function stageCoverScale(photo: Size, radians: number): number {
    return coverScale(photo, STAGE, radians);
}

function toSource(framing: SpineFraming, view: Point): Point {
    const offset = rotate(
        subtract(view, STAGE_CENTER),
        -radiansOf(framing.transform),
    );

    return {
        x: framing.focus.x + offset.x / framing.scale,
        y: framing.focus.y + offset.y / framing.scale,
    };
}

function frameCenterInSource(framing: SpineFraming): Point {
    return toSource(framing, centerOf(framing.crop));
}

/** Keeps the source pixel under the frame center fixed, so zooming and turning pivot on the frame. */
function anchorOnFrameCenter(
    before: SpineFraming,
    next: SpineFraming,
): SpineFraming {
    const source = frameCenterInSource(before);
    const offset = rotate(
        subtract(centerOf(next.crop), STAGE_CENTER),
        -radiansOf(next.transform),
    );

    return {
        ...next,
        focus: {
            x: source.x - offset.x / next.scale,
            y: source.y - offset.y / next.scale,
        },
    };
}

/** Moves the focus just enough that the frame lies inside the photo. */
function keepFrameInPhoto(photo: Size, framing: SpineFraming): SpineFraming {
    const radians = radiansOf(framing.transform);
    const cos = Math.abs(Math.cos(radians));
    const sin = Math.abs(Math.sin(radians));
    const { width, height } = framing.crop;
    const center = frameCenterInSource(framing);
    const halfX = (width * cos + height * sin) / (2 * framing.scale);
    const halfY = (width * sin + height * cos) / (2 * framing.scale);
    const kept = {
        x: clamp(center.x, halfX, photo.width - halfX),
        y: clamp(center.y, halfY, photo.height - halfY),
    };

    return {
        ...framing,
        focus: {
            x: framing.focus.x + kept.x - center.x,
            y: framing.focus.y + kept.y - center.y,
        },
    };
}

function settle(photo: Size, framing: SpineFraming): SpineFraming {
    const radians = radiansOf(framing.transform);
    const minScale = coverScale(photo, framing.crop, radians);
    const maxScale = MAX_ZOOM * stageCoverScale(photo, radians);

    return keepFrameInPhoto(photo, {
        ...framing,
        scale: clamp(framing.scale, minScale, maxScale),
    });
}

export function framingFor(
    photo: Size,
    ratio: number,
    transform: SpineTransform = UPRIGHT,
): SpineFraming {
    const height = INITIAL_FRAME_SHARE * STAGE_HEIGHT;
    const width = Math.min(STAGE_WIDTH, height * ratio);
    const crop = {
        x: (STAGE_WIDTH - width) / 2,
        y: (STAGE_HEIGHT - height) / 2,
        width,
        height,
    };

    return settle(photo, {
        transform,
        scale: coverScale(photo, crop, radiansOf(transform)),
        focus: { x: photo.width / 2, y: photo.height / 2 },
        crop,
    });
}

export function zoomOf(photo: Size, framing: SpineFraming): number {
    return framing.scale / stageCoverScale(photo, radiansOf(framing.transform));
}

export function minZoomOf(photo: Size, framing: SpineFraming): number {
    const radians = radiansOf(framing.transform);

    return (
        coverScale(photo, framing.crop, radians) /
        stageCoverScale(photo, radians)
    );
}

export function zoomFraming(
    photo: Size,
    framing: SpineFraming,
    zoom: number,
): SpineFraming {
    const zoomLimited = clamp(zoom, minZoomOf(photo, framing), MAX_ZOOM);
    const scale =
        zoomLimited * stageCoverScale(photo, radiansOf(framing.transform));

    return settle(photo, anchorOnFrameCenter(framing, { ...framing, scale }));
}

export function panFraming(
    photo: Size,
    framing: SpineFraming,
    delta: Point,
): SpineFraming {
    const offset = rotate(delta, -radiansOf(framing.transform));

    return settle(photo, {
        ...framing,
        focus: {
            x: framing.focus.x - offset.x / framing.scale,
            y: framing.focus.y - offset.y / framing.scale,
        },
    });
}

export function turnFraming(
    photo: Size,
    framing: SpineFraming,
    transform: SpineTransform,
): SpineFraming {
    return settle(
        photo,
        anchorOnFrameCenter(framing, { ...framing, transform }),
    );
}

/** Moves the edges the handle owns; the opposite edges stay where they are, so the photo does not move. */
export function resizeFraming(
    photo: Size,
    framing: SpineFraming,
    { edges, delta, minSide }: FrameResize,
): SpineFraming {
    const { x, y, width, height } = framing.crop;
    const originalRight = x + width;
    const originalBottom = y + height;
    const left = edges.left
        ? Math.max(0, Math.min(x + delta.x, originalRight - minSide))
        : x;
    const right = edges.right
        ? Math.min(
              STAGE_WIDTH,
              Math.max(originalRight + delta.x, left + minSide),
          )
        : originalRight;
    const top = edges.top
        ? Math.max(0, Math.min(y + delta.y, originalBottom - minSide))
        : y;
    const bottom = edges.bottom
        ? Math.min(
              STAGE_HEIGHT,
              Math.max(originalBottom + delta.y, top + minSide),
          )
        : originalBottom;

    return settle(photo, {
        ...framing,
        crop: { x: left, y: top, width: right - left, height: bottom - top },
    });
}

export function photoToStage(framing: SpineFraming): Affine {
    const radians = radiansOf(framing.transform);
    const a = framing.scale * Math.cos(radians);
    const b = framing.scale * Math.sin(radians);
    const c = -b;
    const d = a;

    return {
        a,
        b,
        c,
        d,
        e: STAGE_CENTER.x - (a * framing.focus.x + c * framing.focus.y),
        f: STAGE_CENTER.y - (b * framing.focus.x + d * framing.focus.y),
    };
}

/** The frame's size in source pixels, before any output downscaling. */
export function cropSizeInSource(framing: SpineFraming): Size {
    return {
        width: framing.crop.width / framing.scale,
        height: framing.crop.height / framing.scale,
    };
}

export function cropRatioOf(framing: SpineFraming): number {
    return framing.crop.width / framing.crop.height;
}

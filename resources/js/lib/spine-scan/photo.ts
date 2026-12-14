import { fitScaleOf, STAGE_HEIGHT } from '@/lib/spine-scan/stage-view';
import type { PhotoSize } from '@/lib/spine-scan/stage-view';
import {
    isConvexClockwise,
    quadArea,
    rotateQuad,
} from '@/lib/spine-scan/perspective';
import type { Point, Quad } from '@/lib/spine-scan/perspective';

/** Photos from modern phones exceed the canvas limits of mobile browsers, so they are resized on load. */
const MAX_PHOTO_SIDE = 4096;
const INITIAL_FRAME_STAGE_HEIGHT = 0.6 * STAGE_HEIGHT;
const MIN_SCANNABLE_AREA_SHARE = 0.01;

/** The photo as drawn on the scanner stage, with its pixels cached for the perspective warp. */
export type ScanPhoto = {
    canvas: HTMLCanvasElement;
    pixels: ImageData;
    quad: Quad;
};

function createCanvas(width: number, height: number): HTMLCanvasElement {
    const canvas = document.createElement('canvas');

    canvas.width = width;
    canvas.height = height;

    return canvas;
}

function contextOf(canvas: HTMLCanvasElement): CanvasRenderingContext2D {
    const context = canvas.getContext('2d', { willReadFrequently: true });

    if (context === null) {
        throw new Error('Canvas 2D context is unavailable');
    }

    return context;
}

export function sizeOf(photo: ScanPhoto): PhotoSize {
    return { width: photo.canvas.width, height: photo.canvas.height };
}

/** A centered rectangle with the book's standing ratio, sized to the stage's initial frame. */
function initialQuadOf(size: PhotoSize, ratio: number): Quad {
    const height = Math.min(
        INITIAL_FRAME_STAGE_HEIGHT / fitScaleOf(size),
        size.height,
        size.width / ratio,
    );
    const width = height * ratio;
    const left = (size.width - width) / 2;
    const top = (size.height - height) / 2;

    return [
        { x: left, y: top },
        { x: left + width, y: top },
        { x: left + width, y: top + height },
        { x: left, y: top + height },
    ];
}

export function scanPhotoOf(bitmap: ImageBitmap, ratio: number): ScanPhoto {
    const scale = Math.min(
        1,
        MAX_PHOTO_SIDE / Math.max(bitmap.width, bitmap.height),
    );
    const width = Math.round(bitmap.width * scale);
    const height = Math.round(bitmap.height * scale);
    const canvas = createCanvas(width, height);
    const context = contextOf(canvas);

    context.drawImage(bitmap, 0, 0, width, height);

    return {
        canvas,
        pixels: context.getImageData(0, 0, width, height),
        quad: initialQuadOf({ width, height }, ratio),
    };
}

/** Turns the photo 90 degrees clockwise, carrying the corners along with the pixels. */
export function rotatedScanPhoto(photo: ScanPhoto): ScanPhoto {
    const source = sizeOf(photo);
    const canvas = createCanvas(source.height, source.width);
    const context = contextOf(canvas);

    context.setTransform(0, 1, -1, 0, source.height, 0);
    context.drawImage(photo.canvas, 0, 0);

    return {
        canvas,
        pixels: context.getImageData(0, 0, canvas.width, canvas.height),
        quad: rotateQuad(photo.quad, source.height),
    };
}

export function quadWithCornerMoved(
    quad: Quad,
    index: number,
    delta: Point,
    size: PhotoSize,
): Quad {
    const corner = clampedToPhoto(
        { x: quad[index].x + delta.x, y: quad[index].y + delta.y },
        size,
    );

    return [
        index === 0 ? corner : quad[0],
        index === 1 ? corner : quad[1],
        index === 2 ? corner : quad[2],
        index === 3 ? corner : quad[3],
    ];
}

function clampedToPhoto(point: Point, size: PhotoSize): Point {
    return {
        x: Math.min(size.width, Math.max(0, point.x)),
        y: Math.min(size.height, Math.max(0, point.y)),
    };
}

/** The four corners must form a convex, clockwise quadrilateral that covers a real share of the photo. */
export function isScannable(photo: ScanPhoto): boolean {
    const size = sizeOf(photo);

    return (
        isConvexClockwise(photo.quad) &&
        quadArea(photo.quad) >=
            MIN_SCANNABLE_AREA_SHARE * size.width * size.height
    );
}

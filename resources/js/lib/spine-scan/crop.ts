import { spineSize } from '@/lib/shelf/spine-size';
import type { SpineBook } from '@/types';

export const MAX_SPINE_WIDTH = 400;
export const SPINE_IMAGE_TYPE = 'image/webp';
export const SPINE_IMAGE_QUALITY = 0.9;
export const MAX_ANGLE_DEGREES = 15;
export const MIN_CROP_FRACTION = 0.1;
const PREVIEW_MAX_SIDE = 900;
const RATIO_TOLERANCE = 0.35;

export type SpineImage = ImageBitmap;

/** Quarter turns plus a fine angle, applied to the photo before cropping. */
export type SpineTransform = { quarterTurns: number; angle: number };

/** Crop rectangle as fractions (0 to 1) of the rotated photo's bounds. */
export type CropRect = { x: number; y: number; width: number; height: number };

export type SpineCrop = { transform: SpineTransform; rect: CropRect };

type Size = { width: number; height: number };

export const WHOLE_PHOTO: CropRect = { x: 0, y: 0, width: 1, height: 1 };

export const UPRIGHT: SpineTransform = { quarterTurns: 0, angle: 0 };

function radiansOf({ quarterTurns, angle }: SpineTransform): number {
    return ((quarterTurns * 90 + angle) * Math.PI) / 180;
}

export function rotatedBounds(size: Size, transform: SpineTransform): Size {
    const radians = radiansOf(transform);
    const cos = Math.abs(Math.cos(radians));
    const sin = Math.abs(Math.sin(radians));

    return {
        width: size.width * cos + size.height * sin,
        height: size.width * sin + size.height * cos,
    };
}

function drawRotated(
    target: HTMLCanvasElement,
    image: SpineImage,
    transform: SpineTransform,
    scale: number,
): void {
    const bounds = rotatedBounds(image, transform);
    target.width = Math.round(bounds.width * scale);
    target.height = Math.round(bounds.height * scale);

    const context = target.getContext('2d');

    if (context === null) {
        throw new Error('Canvas 2D context is unavailable');
    }

    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, target.width, target.height);
    context.translate(target.width / 2, target.height / 2);
    context.rotate(radiansOf(transform));
    context.drawImage(
        image,
        (-image.width * scale) / 2,
        (-image.height * scale) / 2,
        image.width * scale,
        image.height * scale,
    );
}

export function drawPreview(
    target: HTMLCanvasElement,
    image: SpineImage,
    transform: SpineTransform,
): void {
    const bounds = rotatedBounds(image, transform);
    const scale = Math.min(
        1,
        PREVIEW_MAX_SIDE / Math.max(bounds.width, bounds.height),
    );

    drawRotated(target, image, transform, scale);
}

function canvasToBlob(canvas: HTMLCanvasElement): Promise<Blob> {
    return new Promise((resolve, reject) => {
        canvas.toBlob(
            (blob) =>
                blob === null
                    ? reject(new Error('Canvas could not be encoded'))
                    : resolve(blob),
            SPINE_IMAGE_TYPE,
            SPINE_IMAGE_QUALITY,
        );
    });
}

export function cropSpineImage(
    image: SpineImage,
    { transform, rect }: SpineCrop,
): Promise<Blob> {
    const bounds = rotatedBounds(image, transform);
    const scale = Math.min(1, MAX_SPINE_WIDTH / (rect.width * bounds.width));
    const rotated = document.createElement('canvas');

    drawRotated(rotated, image, transform, scale);

    const output = document.createElement('canvas');
    const sourceWidth = rect.width * rotated.width;
    const sourceHeight = rect.height * rotated.height;

    output.width = Math.round(sourceWidth);
    output.height = Math.round(sourceHeight);

    const context = output.getContext('2d');

    if (context === null) {
        throw new Error('Canvas 2D context is unavailable');
    }

    context.drawImage(
        rotated,
        rect.x * rotated.width,
        rect.y * rotated.height,
        sourceWidth,
        sourceHeight,
        0,
        0,
        output.width,
        output.height,
    );

    return canvasToBlob(output);
}

/** Cropped photos far from the book's spine proportions are likely misframed, but still allowed. */
export function isCropFarFromSpine(
    crop: SpineCrop,
    image: SpineImage,
    book: SpineBook,
): boolean {
    const bounds = rotatedBounds(image, crop.transform);
    const cropRatio =
        (crop.rect.width * bounds.width) / (crop.rect.height * bounds.height);
    const size = spineSize(book, 1);
    const spineRatio = size.width / size.height;

    return Math.abs(cropRatio / spineRatio - 1) > RATIO_TOLERANCE;
}

export type CropHandle = 'move' | 'nw' | 'ne' | 'sw' | 'se';

function clamp(value: number, min: number, max: number): number {
    return Math.min(max, Math.max(min, value));
}

/** Moves the whole rectangle, or drags one corner, keeping it inside the photo and above the minimum size. */
export function movedRect(
    origin: CropRect,
    handle: CropHandle,
    dx: number,
    dy: number,
): CropRect {
    const left = origin.x;
    const top = origin.y;
    const right = origin.x + origin.width;
    const bottom = origin.y + origin.height;

    if (handle === 'move') {
        return {
            ...origin,
            x: clamp(left + dx, 0, 1 - origin.width),
            y: clamp(top + dy, 0, 1 - origin.height),
        };
    }

    const movesLeft = handle.includes('w');
    const movesTop = handle.includes('n');
    const newLeft = movesLeft
        ? clamp(left + dx, 0, right - MIN_CROP_FRACTION)
        : left;
    const newRight = movesLeft
        ? right
        : clamp(right + dx, left + MIN_CROP_FRACTION, 1);
    const newTop = movesTop
        ? clamp(top + dy, 0, bottom - MIN_CROP_FRACTION)
        : top;
    const newBottom = movesTop
        ? bottom
        : clamp(bottom + dy, top + MIN_CROP_FRACTION, 1);

    return {
        x: newLeft,
        y: newTop,
        width: newRight - newLeft,
        height: newBottom - newTop,
    };
}

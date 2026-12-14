import {
    cropRatioOf,
    cropSizeInSource,
    photoToStage,
    STAGE_WIDTH,
} from '@/lib/spine-scan/framing';
import type { Point, SpineFraming } from '@/lib/spine-scan/framing';

export const MAX_SPINE_WIDTH = 400;
export const MAX_SPINE_HEIGHT = 1200;
export const SPINE_IMAGE_TYPE = 'image/webp';
export const SPINE_IMAGE_QUALITY = 0.9;

const PREVIEW_HEIGHT = 720;
const PREVIEW_WIDTH = Math.round(PREVIEW_HEIGHT * STAGE_WIDTH);

export type SpineImage = ImageBitmap;

function paintStage(
    target: HTMLCanvasElement,
    image: SpineImage,
    framing: SpineFraming,
    origin: Point,
    pixelsPerUnit: number,
): void {
    const context = target.getContext('2d');

    if (context === null) {
        throw new Error('Canvas 2D context is unavailable');
    }

    const { a, b, c, d, e, f } = photoToStage(framing);

    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, target.width, target.height);
    context.setTransform(
        pixelsPerUnit * a,
        pixelsPerUnit * b,
        pixelsPerUnit * c,
        pixelsPerUnit * d,
        pixelsPerUnit * (e - origin.x),
        pixelsPerUnit * (f - origin.y),
    );
    context.drawImage(image, 0, 0);
}

export function drawStagePreview(
    target: HTMLCanvasElement,
    image: SpineImage,
    framing: SpineFraming,
): void {
    target.width = PREVIEW_WIDTH;
    target.height = PREVIEW_HEIGHT;
    paintStage(target, image, framing, { x: 0, y: 0 }, PREVIEW_HEIGHT);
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
    framing: SpineFraming,
): Promise<Blob> {
    const ratio = cropRatioOf(framing);
    const sourceWidth = cropSizeInSource(framing).width;
    const width = Math.max(
        1,
        Math.min(
            MAX_SPINE_WIDTH,
            Math.round(sourceWidth),
            Math.floor(MAX_SPINE_HEIGHT * ratio),
        ),
    );
    const output = document.createElement('canvas');

    output.width = width;
    output.height = Math.max(1, Math.round(width / ratio));

    paintStage(
        output,
        image,
        framing,
        framing.crop,
        width / framing.crop.width,
    );

    return canvasToBlob(output);
}

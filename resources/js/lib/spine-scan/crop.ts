import {
    frameSizeInSource,
    photoToFrame,
    type SpineFraming,
    type SpineFrame,
} from '@/lib/spine-scan/framing';

export const MAX_SPINE_WIDTH = 400;
export const SPINE_IMAGE_TYPE = 'image/webp';
export const SPINE_IMAGE_QUALITY = 0.9;
export const FRAME_SHARE = 0.8;

const PREVIEW_WIDTH = 960;
const PREVIEW_HEIGHT = 720;

export type SpineImage = ImageBitmap;

export function frameOf(image: SpineImage, ratio: number): SpineFrame {
    return { photo: { width: image.width, height: image.height }, ratio };
}

function paintFrame(
    target: HTMLCanvasElement,
    image: SpineImage,
    frame: SpineFrame,
    framing: SpineFraming,
    pixelsPerUnit: number,
): void {
    const context = target.getContext('2d');

    if (context === null) {
        throw new Error('Canvas 2D context is unavailable');
    }

    const { a, b, c, d, e, f } = photoToFrame(frame, framing);
    const centerX = target.width / 2;
    const centerY = target.height / 2;

    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, target.width, target.height);
    context.setTransform(
        pixelsPerUnit * a,
        pixelsPerUnit * b,
        pixelsPerUnit * c,
        pixelsPerUnit * d,
        pixelsPerUnit * e + centerX,
        pixelsPerUnit * f + centerY,
    );
    context.drawImage(image, 0, 0);
}

export function drawFramePreview(
    target: HTMLCanvasElement,
    image: SpineImage,
    frame: SpineFrame,
    framing: SpineFraming,
): void {
    target.width = PREVIEW_WIDTH;
    target.height = PREVIEW_HEIGHT;
    paintFrame(target, image, frame, framing, PREVIEW_HEIGHT * FRAME_SHARE);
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
    frame: SpineFrame,
    framing: SpineFraming,
): Promise<Blob> {
    const frameSize = frameSizeInSource(frame, framing);
    const output = document.createElement('canvas');

    output.width = Math.min(MAX_SPINE_WIDTH, Math.round(frameSize.width));
    output.height = Math.round(output.width / frame.ratio);

    paintFrame(output, image, frame, framing, output.height);

    return canvasToBlob(output);
}

import { longestEdgeBetween, warpToRect } from '@/lib/spine-scan/perspective';
import type { Quad } from '@/lib/spine-scan/perspective';

const MAX_SPINE_WIDTH = 400;
const MAX_SPINE_HEIGHT = 1200;
export const SPINE_IMAGE_TYPE = 'image/webp';
const SPINE_IMAGE_QUALITY = 0.9;

const TOP_EDGE = [0, 1] as const;
const RIGHT_EDGE = [1, 2] as const;
const BOTTOM_EDGE = [2, 3] as const;
const LEFT_EDGE = [3, 0] as const;

type OutputSize = { width: number; height: number };

/**
 * The flattened spine is as tall as the framed spine is in the photo, but never upscaled
 * past the quad's own edges and never beyond the stored maximum.
 */
function outputSizeOf(quad: Quad, ratio: number): OutputSize {
    const verticalEdge = Math.max(
        longestEdgeBetween(quad, ...RIGHT_EDGE),
        longestEdgeBetween(quad, ...LEFT_EDGE),
    );
    const horizontalEdge = Math.max(
        longestEdgeBetween(quad, ...TOP_EDGE),
        longestEdgeBetween(quad, ...BOTTOM_EDGE),
    );
    const height = Math.max(
        1,
        Math.round(
            Math.min(
                MAX_SPINE_HEIGHT,
                verticalEdge,
                Math.floor(MAX_SPINE_WIDTH / ratio),
                horizontalEdge / ratio,
            ),
        ),
    );

    return { width: Math.max(1, Math.round(height * ratio)), height };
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

export function warpSpineImage(
    pixels: ImageData,
    quad: Quad,
    ratio: number,
): Promise<Blob> {
    const { width, height } = outputSizeOf(quad, ratio);
    const flat = warpToRect(pixels, quad, width, height);
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');

    if (context === null) {
        throw new Error('Canvas 2D context is unavailable');
    }

    canvas.width = width;
    canvas.height = height;
    context.putImageData(new ImageData(flat.data, width, height), 0, 0);

    return canvasToBlob(canvas);
}

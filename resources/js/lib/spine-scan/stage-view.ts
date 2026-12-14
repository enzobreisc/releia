import type { Point } from '@/lib/spine-scan/perspective';

export const STAGE_WIDTH = 4 / 3;
export const STAGE_HEIGHT = 1;
export const MIN_ZOOM = 1;
export const MAX_ZOOM = 6;

const STAGE_CENTER: Point = { x: STAGE_WIDTH / 2, y: STAGE_HEIGHT / 2 };

export type PhotoSize = { width: number; height: number };

/** The photo point shown at the middle of the stage, and how far the photo is magnified past its fit. */
export type StageView = { zoom: number; center: Point };

function clamp(value: number, min: number, max: number): number {
    return Math.min(max, Math.max(min, value));
}

export function fitScaleOf(photo: PhotoSize): number {
    return Math.min(STAGE_WIDTH / photo.width, STAGE_HEIGHT / photo.height);
}

/** Stage units per photo pixel. */
function scaleOf(photo: PhotoSize, view: StageView): number {
    return fitScaleOf(photo) * view.zoom;
}

export function fitViewOf(photo: PhotoSize): StageView {
    return {
        zoom: MIN_ZOOM,
        center: { x: photo.width / 2, y: photo.height / 2 },
    };
}

export function photoToStage(
    photo: PhotoSize,
    view: StageView,
    point: Point,
): Point {
    const scale = scaleOf(photo, view);

    return {
        x: STAGE_CENTER.x + (point.x - view.center.x) * scale,
        y: STAGE_CENTER.y + (point.y - view.center.y) * scale,
    };
}

function stageToPhoto(photo: PhotoSize, view: StageView, point: Point): Point {
    const scale = scaleOf(photo, view);

    return {
        x: view.center.x + (point.x - STAGE_CENTER.x) / scale,
        y: view.center.y + (point.y - STAGE_CENTER.y) / scale,
    };
}

function withCenterInPhoto(photo: PhotoSize, view: StageView): StageView {
    return {
        zoom: view.zoom,
        center: {
            x: clamp(view.center.x, 0, photo.width),
            y: clamp(view.center.y, 0, photo.height),
        },
    };
}

/** Zooms around a stage point, keeping the photo point under it where it is. */
export function zoomedView(
    photo: PhotoSize,
    view: StageView,
    zoom: number,
    anchor: Point,
): StageView {
    const nextZoom = clamp(zoom, MIN_ZOOM, MAX_ZOOM);
    const under = stageToPhoto(photo, view, anchor);
    const scale = fitScaleOf(photo) * nextZoom;

    return withCenterInPhoto(photo, {
        zoom: nextZoom,
        center: {
            x: under.x - (anchor.x - STAGE_CENTER.x) / scale,
            y: under.y - (anchor.y - STAGE_CENTER.y) / scale,
        },
    });
}

export function pannedView(
    photo: PhotoSize,
    view: StageView,
    delta: Point,
): StageView {
    const scale = scaleOf(photo, view);

    return withCenterInPhoto(photo, {
        zoom: view.zoom,
        center: {
            x: view.center.x - delta.x / scale,
            y: view.center.y - delta.y / scale,
        },
    });
}

/** Source side, in photo pixels, that a loupe of `diameterPx` shows at `magnification` on a stage `stageHeightPx` tall. */
export function loupeSourceSide(
    photo: PhotoSize,
    view: StageView,
    stageHeightPx: number,
    diameterPx: number,
    magnification: number,
): number {
    return diameterPx / (magnification * scaleOf(photo, view) * stageHeightPx);
}

export function stageUnitsPerPixel(stageHeightPx: number): number {
    return STAGE_HEIGHT / stageHeightPx;
}

/** Photo pixels covered by one screen pixel at the current zoom. */
export function photoUnitsPerPixel(
    photo: PhotoSize,
    view: StageView,
    stageHeightPx: number,
): number {
    return stageUnitsPerPixel(stageHeightPx) / scaleOf(photo, view);
}

const STAGE_CANVAS_HEIGHT = 720;

function contextOf(canvas: HTMLCanvasElement): CanvasRenderingContext2D {
    const context = canvas.getContext('2d');

    if (context === null) {
        throw new Error('Canvas 2D context is unavailable');
    }

    return context;
}

/** Paints the photo through the view onto a white stage canvas. */
export function drawPhotoView(
    target: HTMLCanvasElement,
    photo: HTMLCanvasElement,
    view: StageView,
): void {
    target.width = Math.round(STAGE_CANVAS_HEIGHT * STAGE_WIDTH);
    target.height = STAGE_CANVAS_HEIGHT;

    const context = contextOf(target);
    const size = { width: photo.width, height: photo.height };
    const scale = scaleOf(size, view) * STAGE_CANVAS_HEIGHT;

    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, target.width, target.height);
    context.setTransform(
        scale,
        0,
        0,
        scale,
        STAGE_CENTER.x * STAGE_CANVAS_HEIGHT - view.center.x * scale,
        STAGE_CENTER.y * STAGE_CANVAS_HEIGHT - view.center.y * scale,
    );
    context.imageSmoothingQuality = 'high';
    context.drawImage(photo, 0, 0);
}

/** Paints the square of photo around `center` magnified to fill the loupe canvas. */
export function drawLoupe(
    target: HTMLCanvasElement,
    photo: HTMLCanvasElement,
    center: Point,
    sourceSide: number,
): void {
    const context = contextOf(target);
    const half = sourceSide / 2;

    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, target.width, target.height);
    context.imageSmoothingQuality = 'high';
    context.drawImage(
        photo,
        center.x - half,
        center.y - half,
        sourceSide,
        sourceSide,
        0,
        0,
        target.width,
        target.height,
    );
}

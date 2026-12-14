import type { PointerEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/form';
import {
    LOUPE_DIAMETER_PX,
    loupeCenterOf,
    ScanLoupe,
} from '@/components/spine-scan/scan-loupe';
import { ScanCornerHandle } from '@/components/spine-scan/scan-corner-handle';
import { ScanOutline } from '@/components/spine-scan/scan-outline';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';
import { rotateQuarterTurn } from '@/lib/spine-scan/perspective';
import type { Point, Quad } from '@/lib/spine-scan/perspective';
import {
    quadWithCornerMoved,
    rotatedScanPhoto,
    sizeOf,
} from '@/lib/spine-scan/photo';
import type { ScanPhoto } from '@/lib/spine-scan/photo';
import {
    drawPhotoView,
    fitViewOf,
    loupeSourceSide,
    MAX_ZOOM,
    MIN_ZOOM,
    pannedView,
    photoToStage,
    photoUnitsPerPixel,
    STAGE_HEIGHT,
    STAGE_WIDTH,
    stageUnitsPerPixel,
    zoomedView,
} from '@/lib/spine-scan/stage-view';
import type { StageView } from '@/lib/spine-scan/stage-view';

const ZOOM_STEP = 1.25;
const WHEEL_SENSITIVITY = 0.002;
const LOUPE_MAGNIFICATION = 4;

const CORNER_LABELS: readonly TranslationKey[] = [
    'Canto superior esquerdo',
    'Canto superior direito',
    'Canto inferior direito',
    'Canto inferior esquerdo',
];

type Gesture =
    | { kind: 'pan'; pointer: Point; origin: StageView }
    | { kind: 'corner'; index: number; pointer: Point; origin: Quad };

type Loupe = {
    index: number;
    pointer: Point;
    stage: { width: number; height: number };
};

function clientPointOf(event: { clientX: number; clientY: number }): Point {
    return { x: event.clientX, y: event.clientY };
}

function scaled(point: Point, factor: number): Point {
    return { x: point.x * factor, y: point.y * factor };
}

export function ScanEditor({
    photo,
    onChange,
}: {
    photo: ScanPhoto;
    onChange: (photo: ScanPhoto) => void;
}) {
    const { t } = useTranslation();
    const stageRef = useRef<HTMLDivElement>(null);
    const canvasRef = useRef<HTMLCanvasElement>(null);
    const gestureRef = useRef<Gesture | null>(null);
    const [view, setView] = useState<StageView>(() => fitViewOf(sizeOf(photo)));
    const [loupe, setLoupe] = useState<Loupe | null>(null);

    const size = sizeOf(photo);
    const corners = photo.quad.map((corner) =>
        photoToStage(size, view, corner),
    );

    useEffect(() => {
        if (canvasRef.current !== null) {
            drawPhotoView(canvasRef.current, photo.canvas, view);
        }
    }, [photo, view]);

    useEffect(() => {
        const stage = stageRef.current;

        if (stage === null) {
            return;
        }

        const handleWheel = (event: WheelEvent) => {
            event.preventDefault();

            const rect = stage.getBoundingClientRect();
            const unitsPerPixel = stageUnitsPerPixel(rect.height);
            const anchor = scaled(
                { x: event.clientX - rect.left, y: event.clientY - rect.top },
                unitsPerPixel,
            );

            setView(
                zoomedView(
                    sizeOf(photo),
                    view,
                    view.zoom * Math.exp(-event.deltaY * WHEEL_SENSITIVITY),
                    anchor,
                ),
            );
        };

        stage.addEventListener('wheel', handleWheel, { passive: false });

        return () => stage.removeEventListener('wheel', handleWheel);
    }, [photo, view]);

    function measureStage(): DOMRect | undefined {
        return stageRef.current?.getBoundingClientRect();
    }

    function zoomByStep(factor: number) {
        setView(
            zoomedView(size, view, view.zoom * factor, {
                x: STAGE_WIDTH / 2,
                y: STAGE_HEIGHT / 2,
            }),
        );
    }

    function resetView() {
        setView(fitViewOf(size));
    }

    function startPan(event: PointerEvent<HTMLDivElement>) {
        event.currentTarget.setPointerCapture(event.pointerId);
        gestureRef.current = {
            kind: 'pan',
            pointer: clientPointOf(event),
            origin: view,
        };
    }

    function startCorner(
        event: PointerEvent<HTMLButtonElement>,
        index: number,
    ) {
        event.currentTarget.setPointerCapture(event.pointerId);
        gestureRef.current = {
            kind: 'corner',
            index,
            pointer: clientPointOf(event),
            origin: photo.quad,
        };
    }

    function moveGesture(event: PointerEvent<HTMLDivElement>) {
        const gesture = gestureRef.current;
        const rect = measureStage();

        if (gesture === null || rect === undefined) {
            return;
        }

        const pixelDelta = {
            x: event.clientX - gesture.pointer.x,
            y: event.clientY - gesture.pointer.y,
        };

        if (gesture.kind === 'pan') {
            setView(
                pannedView(
                    size,
                    gesture.origin,
                    scaled(pixelDelta, stageUnitsPerPixel(rect.height)),
                ),
            );

            return;
        }

        const photoDelta = scaled(
            pixelDelta,
            photoUnitsPerPixel(size, view, rect.height),
        );

        onChange({
            ...photo,
            quad: quadWithCornerMoved(
                gesture.origin,
                gesture.index,
                photoDelta,
                size,
            ),
        });
        setLoupe({
            index: gesture.index,
            pointer: {
                x: event.clientX - rect.left,
                y: event.clientY - rect.top,
            },
            stage: { width: rect.width, height: rect.height },
        });
    }

    function endGesture() {
        gestureRef.current = null;
        setLoupe(null);
    }

    function nudgeCorner(index: number, direction: Point, pixels: number) {
        const rect = measureStage();

        if (rect === undefined) {
            return;
        }

        const photoDelta = scaled(
            direction,
            pixels * photoUnitsPerPixel(size, view, rect.height),
        );

        onChange({
            ...photo,
            quad: quadWithCornerMoved(photo.quad, index, photoDelta, size),
        });
    }

    function rotate() {
        const rotated = rotatedScanPhoto(photo);

        setView((current) => ({
            zoom: current.zoom,
            center: rotateQuarterTurn(current.center, size.height),
        }));
        onChange(rotated);
    }

    return (
        <div className="flex flex-col gap-4">
            <div
                ref={stageRef}
                role="group"
                aria-label={t('Área da lombada')}
                className="relative aspect-4/3 w-full touch-none select-none"
                onPointerDown={startPan}
                onPointerMove={moveGesture}
                onPointerUp={endGesture}
                onPointerCancel={endGesture}
                onDoubleClick={resetView}
            >
                <div className="absolute inset-0 cursor-grab overflow-hidden rounded-sm active:cursor-grabbing">
                    <canvas
                        ref={canvasRef}
                        className="absolute inset-0 size-full"
                    />
                    <ScanOutline corners={corners} />
                </div>
                {corners.map((corner, index) => (
                    <ScanCornerHandle
                        key={CORNER_LABELS[index]}
                        label={CORNER_LABELS[index]}
                        position={corner}
                        onPointerDown={(event) => startCorner(event, index)}
                        onNudge={(direction, pixels) =>
                            nudgeCorner(index, direction, pixels)
                        }
                    />
                ))}
                {loupe !== null && (
                    <ScanLoupe
                        source={photo.canvas}
                        corner={photo.quad[loupe.index]}
                        sourceSide={loupeSourceSide(
                            size,
                            view,
                            loupe.stage.height,
                            LOUPE_DIAMETER_PX,
                            LOUPE_MAGNIFICATION,
                        )}
                        position={loupeCenterOf(loupe.pointer, loupe.stage)}
                    />
                )}
            </div>
            <div className="flex flex-wrap items-center gap-3">
                <Button variant="secondary" size="sm" onClick={rotate}>
                    {t('Girar 90°')}
                </Button>
                <Button
                    variant="secondary"
                    size="sm"
                    aria-label={t('Afastar')}
                    disabled={view.zoom <= MIN_ZOOM}
                    onClick={() => zoomByStep(1 / ZOOM_STEP)}
                >
                    −
                </Button>
                <Button
                    variant="secondary"
                    size="sm"
                    aria-label={t('Aproximar')}
                    disabled={view.zoom >= MAX_ZOOM}
                    onClick={() => zoomByStep(ZOOM_STEP)}
                >
                    +
                </Button>
            </div>
        </div>
    );
}

import type { KeyboardEvent, PointerEvent } from 'react';
import { useEffect, useRef } from 'react';
import {
    ARROW_DIRECTIONS,
    CROP_HANDLES,
    CropHandle,
    frameStyleOf,
} from '@/components/spine-scan/crop-handles';
import type { CropHandleSpec } from '@/components/spine-scan/crop-handles';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { drawStagePreview } from '@/lib/spine-scan/crop';
import type { SpineImage } from '@/lib/spine-scan/crop';
import {
    framingFor,
    MAX_ANGLE_DEGREES,
    MAX_ZOOM,
    minZoomOf,
    panFraming,
    resizeFraming,
    turnFraming,
    zoomFraming,
    zoomOf,
} from '@/lib/spine-scan/framing';
import type {
    Point,
    ResizeEdges,
    SpineFraming,
} from '@/lib/spine-scan/framing';

const PAN_STEP = 0.02;
const RESIZE_STEP = 0.01;
const ZOOM_STEP = 1.25;
const WHEEL_SENSITIVITY = 0.002;
const MIN_FRAME_SIDE_PX = 24;

type Drag =
    | { kind: 'pan'; pointer: Point; origin: SpineFraming }
    | {
          kind: 'resize';
          pointer: Point;
          origin: SpineFraming;
          edges: ResizeEdges;
      };

function pointerOf(event: PointerEvent<HTMLElement>): Point {
    return { x: event.clientX, y: event.clientY };
}

function scaled(direction: Point, step: number): Point {
    return { x: direction.x * step, y: direction.y * step };
}

export function CropEditor({
    image,
    framing,
    ratio,
    onChange,
}: {
    image: SpineImage;
    framing: SpineFraming;
    ratio: number;
    onChange: (framing: SpineFraming) => void;
}) {
    const { t } = useTranslation();
    const canvasRef = useRef<HTMLCanvasElement>(null);
    const stageRef = useRef<HTMLDivElement>(null);
    const dragRef = useRef<Drag | null>(null);
    const zoom = zoomOf(image, framing);
    const minZoom = minZoomOf(image, framing);

    useEffect(() => {
        if (canvasRef.current !== null) {
            drawStagePreview(canvasRef.current, image, framing);
        }
    }, [image, framing]);

    useEffect(() => {
        const stage = stageRef.current;

        if (stage === null) {
            return;
        }

        function handleWheel(event: WheelEvent) {
            event.preventDefault();
            onChange(
                zoomFraming(
                    image,
                    framing,
                    zoomOf(image, framing) *
                        Math.exp(-event.deltaY * WHEEL_SENSITIVITY),
                ),
            );
        }

        stage.addEventListener('wheel', handleWheel, { passive: false });

        return () => stage.removeEventListener('wheel', handleWheel);
    }, [image, framing, onChange]);

    function stageHeightPx(): number {
        return stageRef.current?.getBoundingClientRect().height ?? 1;
    }

    function zoomTo(nextZoom: number) {
        onChange(zoomFraming(image, framing, nextZoom));
    }

    function startPan(event: PointerEvent<HTMLDivElement>) {
        event.currentTarget.setPointerCapture(event.pointerId);
        dragRef.current = {
            kind: 'pan',
            pointer: pointerOf(event),
            origin: framing,
        };
    }

    function startResize(
        event: PointerEvent<HTMLButtonElement>,
        spec: CropHandleSpec,
    ) {
        event.currentTarget.setPointerCapture(event.pointerId);
        dragRef.current = {
            kind: 'resize',
            pointer: pointerOf(event),
            origin: framing,
            edges: spec.edges,
        };
    }

    function moveDrag(event: PointerEvent<HTMLDivElement>) {
        const drag = dragRef.current;

        if (drag === null) {
            return;
        }

        const unitsPerPx = 1 / stageHeightPx();
        const delta = scaled(
            {
                x: event.clientX - drag.pointer.x,
                y: event.clientY - drag.pointer.y,
            },
            unitsPerPx,
        );

        onChange(
            drag.kind === 'pan'
                ? panFraming(image, drag.origin, delta)
                : resizeFraming(image, drag.origin, {
                      edges: drag.edges,
                      delta,
                      minSide: MIN_FRAME_SIDE_PX * unitsPerPx,
                  }),
        );
    }

    function endDrag() {
        dragRef.current = null;
    }

    function nudgeFrame(spec: CropHandleSpec, direction: Point) {
        onChange(
            resizeFraming(image, framing, {
                edges: spec.edges,
                delta: scaled(direction, RESIZE_STEP),
                minSide: MIN_FRAME_SIDE_PX / stageHeightPx(),
            }),
        );
    }

    function handleKeyDown(event: KeyboardEvent<HTMLDivElement>) {
        const direction = ARROW_DIRECTIONS[event.key];

        if (direction !== undefined) {
            event.preventDefault();
            onChange(panFraming(image, framing, scaled(direction, PAN_STEP)));

            return;
        }

        if (event.key === '+' || event.key === '=') {
            event.preventDefault();
            zoomTo(zoom * ZOOM_STEP);
        }

        if (event.key === '-' || event.key === '_') {
            event.preventDefault();
            zoomTo(zoom / ZOOM_STEP);
        }
    }

    function rotateQuarterTurn() {
        onChange(
            turnFraming(image, framing, {
                quarterTurns: (framing.transform.quarterTurns + 1) % 4,
                angle: framing.transform.angle,
            }),
        );
    }

    function setAngle(angle: number) {
        onChange(turnFraming(image, framing, { ...framing.transform, angle }));
    }

    function resetFraming() {
        onChange(framingFor(image, ratio, framing.transform));
    }

    return (
        <div className="flex flex-col gap-4">
            <div
                ref={stageRef}
                role="group"
                tabIndex={0}
                aria-label={t('Área da lombada')}
                className="relative aspect-4/3 w-full cursor-grab touch-none select-none focus-visible:outline-2 focus-visible:outline-accent active:cursor-grabbing"
                onPointerDown={startPan}
                onPointerMove={moveDrag}
                onPointerUp={endDrag}
                onPointerCancel={endDrag}
                onDoubleClick={resetFraming}
                onKeyDown={handleKeyDown}
            >
                <div className="absolute inset-0 overflow-hidden rounded-sm">
                    <canvas
                        ref={canvasRef}
                        className="absolute inset-0 size-full"
                    />
                    <div
                        aria-hidden
                        className="pointer-events-none absolute border-2 border-accent shadow-[0_0_0_9999px_rgb(0_0_0/.45)]"
                        style={frameStyleOf(framing.crop)}
                    />
                </div>
                {CROP_HANDLES.map((spec) => (
                    <CropHandle
                        key={spec.label}
                        spec={spec}
                        crop={framing.crop}
                        onPointerDown={(event) => startResize(event, spec)}
                        onNudge={(direction) => nudgeFrame(spec, direction)}
                    />
                ))}
            </div>
            <div className="flex flex-wrap items-center gap-3">
                <Button
                    variant="secondary"
                    size="sm"
                    onClick={rotateQuarterTurn}
                >
                    {t('Girar 90°')}
                </Button>
                <Button
                    variant="secondary"
                    size="sm"
                    aria-label={t('Afastar')}
                    onClick={() => zoomTo(zoom / ZOOM_STEP)}
                >
                    −
                </Button>
                <label className="flex flex-1 items-center gap-3 text-caption font-semibold text-secondary">
                    {t('Zoom')}
                    <input
                        type="range"
                        min={minZoom}
                        max={MAX_ZOOM}
                        step={0.01}
                        value={zoom}
                        onChange={(event) => zoomTo(Number(event.target.value))}
                        className="flex-1 accent-accent"
                    />
                </label>
                <Button
                    variant="secondary"
                    size="sm"
                    aria-label={t('Aproximar')}
                    onClick={() => zoomTo(zoom * ZOOM_STEP)}
                >
                    +
                </Button>
            </div>
            <label className="flex items-center gap-3 text-caption font-semibold text-secondary">
                {t('Inclinação fina')}
                <input
                    type="range"
                    min={-MAX_ANGLE_DEGREES}
                    max={MAX_ANGLE_DEGREES}
                    step={0.5}
                    value={framing.transform.angle}
                    onChange={(event) => setAngle(Number(event.target.value))}
                    className="flex-1 accent-accent"
                />
                <span className="w-12 text-right tabular-nums">
                    {framing.transform.angle}°
                </span>
            </label>
        </div>
    );
}

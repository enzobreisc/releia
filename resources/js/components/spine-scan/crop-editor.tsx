import type { KeyboardEvent, PointerEvent } from 'react';
import { useEffect, useMemo, useRef } from 'react';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { drawFramePreview, FRAME_SHARE, frameOf } from '@/lib/spine-scan/crop';
import type { SpineImage } from '@/lib/spine-scan/crop';
import {
    INITIAL_FRAMING,
    MAX_ANGLE_DEGREES,
    MAX_ZOOM,
    MIN_ZOOM,
    panFraming,
    turnFraming,
    zoomFraming,
} from '@/lib/spine-scan/framing';
import type { Point, SpineFraming } from '@/lib/spine-scan/framing';

const PAN_STEP = 0.02;
const ZOOM_STEP = 1.25;
const WHEEL_SENSITIVITY = 0.002;

const PAN_BY_KEY: Partial<Record<string, Point>> = {
    ArrowLeft: { x: -PAN_STEP, y: 0 },
    ArrowRight: { x: PAN_STEP, y: 0 },
    ArrowUp: { x: 0, y: -PAN_STEP },
    ArrowDown: { x: 0, y: PAN_STEP },
};

type Drag = {
    pointer: Point;
    origin: SpineFraming;
};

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
    const frame = useMemo(() => frameOf(image, ratio), [image, ratio]);

    useEffect(() => {
        if (canvasRef.current !== null) {
            drawFramePreview(canvasRef.current, image, frame, framing);
        }
    }, [image, frame, framing]);

    useEffect(() => {
        const stage = stageRef.current;

        if (stage === null) {
            return;
        }

        function handleWheel(event: WheelEvent) {
            event.preventDefault();
            onChange(
                zoomFraming(
                    frame,
                    framing,
                    framing.zoom * Math.exp(-event.deltaY * WHEEL_SENSITIVITY),
                ),
            );
        }

        stage.addEventListener('wheel', handleWheel, { passive: false });

        return () => stage.removeEventListener('wheel', handleWheel);
    }, [frame, framing, onChange]);

    function zoomTo(zoom: number) {
        onChange(zoomFraming(frame, framing, zoom));
    }

    function startPan(event: PointerEvent<HTMLDivElement>) {
        event.currentTarget.setPointerCapture(event.pointerId);
        dragRef.current = {
            pointer: { x: event.clientX, y: event.clientY },
            origin: framing,
        };
    }

    function movePan(event: PointerEvent<HTMLDivElement>) {
        const drag = dragRef.current;
        const stage = stageRef.current;

        if (drag === null || stage === null) {
            return;
        }

        const frameHeightPx =
            stage.getBoundingClientRect().height * FRAME_SHARE;
        const delta = {
            x: (event.clientX - drag.pointer.x) / frameHeightPx,
            y: (event.clientY - drag.pointer.y) / frameHeightPx,
        };

        onChange(panFraming(frame, drag.origin, delta));
    }

    function endPan() {
        dragRef.current = null;
    }

    function handleKeyDown(event: KeyboardEvent<HTMLDivElement>) {
        const pan = PAN_BY_KEY[event.key];

        if (pan !== undefined) {
            event.preventDefault();
            onChange(panFraming(frame, framing, pan));

            return;
        }

        if (event.key === '+' || event.key === '=') {
            event.preventDefault();
            zoomTo(framing.zoom * ZOOM_STEP);
        }

        if (event.key === '-' || event.key === '_') {
            event.preventDefault();
            zoomTo(framing.zoom / ZOOM_STEP);
        }
    }

    function rotateQuarterTurn() {
        onChange(
            turnFraming(frame, framing, {
                quarterTurns: (framing.transform.quarterTurns + 1) % 4,
                angle: framing.transform.angle,
            }),
        );
    }

    function setAngle(angle: number) {
        onChange(turnFraming(frame, framing, { ...framing.transform, angle }));
    }

    function resetFraming() {
        onChange({ ...INITIAL_FRAMING, transform: framing.transform });
    }

    return (
        <div className="flex flex-col gap-4">
            <div
                ref={stageRef}
                role="group"
                tabIndex={0}
                aria-label={t('Área da lombada')}
                className="relative aspect-4/3 w-full cursor-grab touch-none overflow-hidden rounded-sm select-none focus-visible:outline-2 focus-visible:outline-accent active:cursor-grabbing"
                onPointerDown={startPan}
                onPointerMove={movePan}
                onPointerUp={endPan}
                onPointerCancel={endPan}
                onDoubleClick={resetFraming}
                onKeyDown={handleKeyDown}
            >
                <canvas
                    ref={canvasRef}
                    className="absolute inset-0 size-full"
                />
                <div
                    aria-hidden
                    className="pointer-events-none absolute top-1/2 left-1/2 -translate-1/2 border-2 border-accent shadow-[0_0_0_9999px_rgb(0_0_0/.45)]"
                    style={{
                        height: `${FRAME_SHARE * 100}%`,
                        aspectRatio: ratio,
                    }}
                />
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
                    onClick={() => zoomTo(framing.zoom / ZOOM_STEP)}
                >
                    −
                </Button>
                <label className="flex flex-1 items-center gap-3 text-caption font-semibold text-secondary">
                    {t('Zoom')}
                    <input
                        type="range"
                        min={MIN_ZOOM}
                        max={MAX_ZOOM}
                        step={0.01}
                        value={framing.zoom}
                        onChange={(event) => zoomTo(Number(event.target.value))}
                        className="flex-1 accent-accent"
                    />
                </label>
                <Button
                    variant="secondary"
                    size="sm"
                    aria-label={t('Aproximar')}
                    onClick={() => zoomTo(framing.zoom * ZOOM_STEP)}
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

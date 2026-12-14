import type { PointerEvent } from 'react';
import { useEffect, useRef } from 'react';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import {
    MAX_ANGLE_DEGREES,
    movedRect,
    WHOLE_PHOTO,
    drawPreview,
} from '@/lib/spine-scan/crop';
import type {
    CropHandle,
    CropRect,
    SpineCrop,
    SpineImage,
} from '@/lib/spine-scan/crop';

const HANDLES: { handle: CropHandle; className: string }[] = [
    { handle: 'nw', className: '-top-1.5 -left-1.5 cursor-nwse-resize' },
    { handle: 'ne', className: '-top-1.5 -right-1.5 cursor-nesw-resize' },
    { handle: 'sw', className: '-bottom-1.5 -left-1.5 cursor-nesw-resize' },
    { handle: 'se', className: '-right-1.5 -bottom-1.5 cursor-nwse-resize' },
];

type Drag = {
    handle: CropHandle;
    pointerX: number;
    pointerY: number;
    origin: CropRect;
};

export function CropEditor({
    image,
    crop,
    onChange,
}: {
    image: SpineImage;
    crop: SpineCrop;
    onChange: (crop: SpineCrop) => void;
}) {
    const { t } = useTranslation();
    const canvasRef = useRef<HTMLCanvasElement>(null);
    const stageRef = useRef<HTMLDivElement>(null);
    const dragRef = useRef<Drag | null>(null);

    useEffect(() => {
        if (canvasRef.current !== null) {
            drawPreview(canvasRef.current, image, crop.transform);
        }
    }, [image, crop.transform]);

    function startDrag(handle: CropHandle, event: PointerEvent<HTMLElement>) {
        event.currentTarget.setPointerCapture(event.pointerId);
        dragRef.current = {
            handle,
            pointerX: event.clientX,
            pointerY: event.clientY,
            origin: crop.rect,
        };
    }

    function moveDrag(event: PointerEvent<HTMLElement>) {
        const drag = dragRef.current;
        const stage = stageRef.current;

        if (drag === null || stage === null) {
            return;
        }

        const box = stage.getBoundingClientRect();
        const rect = movedRect(
            drag.origin,
            drag.handle,
            (event.clientX - drag.pointerX) / box.width,
            (event.clientY - drag.pointerY) / box.height,
        );
        onChange({ ...crop, rect });
    }

    function endDrag() {
        dragRef.current = null;
    }

    function rotateQuarterTurn() {
        onChange({
            transform: {
                quarterTurns: (crop.transform.quarterTurns + 1) % 4,
                angle: crop.transform.angle,
            },
            rect: WHOLE_PHOTO,
        });
    }

    function setAngle(angle: number) {
        onChange({ ...crop, transform: { ...crop.transform, angle } });
    }

    const { rect } = crop;

    return (
        <div className="flex flex-col gap-4">
            <div
                ref={stageRef}
                className="relative mx-auto w-full touch-none select-none"
                onPointerMove={moveDrag}
                onPointerUp={endDrag}
                onPointerCancel={endDrag}
            >
                <canvas
                    ref={canvasRef}
                    className="block h-auto w-full rounded-sm"
                />
                <div
                    role="group"
                    aria-label={t('Área da lombada')}
                    className="absolute cursor-move border-2 border-accent shadow-[0_0_0_9999px_rgb(0_0_0/.45)]"
                    style={{
                        left: `${rect.x * 100}%`,
                        top: `${rect.y * 100}%`,
                        width: `${rect.width * 100}%`,
                        height: `${rect.height * 100}%`,
                    }}
                    onPointerDown={(event) => startDrag('move', event)}
                >
                    {HANDLES.map(({ handle, className }) => (
                        <span
                            key={handle}
                            aria-hidden
                            onPointerDown={(event) => {
                                event.stopPropagation();
                                startDrag(handle, event);
                            }}
                            className={`absolute size-4 rounded-full border-2 border-accent bg-white ${className}`}
                        />
                    ))}
                </div>
            </div>
            <div className="flex flex-wrap items-center gap-3">
                <Button
                    variant="secondary"
                    size="sm"
                    onClick={rotateQuarterTurn}
                >
                    {t('Girar 90°')}
                </Button>
                <label className="flex flex-1 items-center gap-3 text-caption font-semibold text-secondary">
                    {t('Inclinação fina')}
                    <input
                        type="range"
                        min={-MAX_ANGLE_DEGREES}
                        max={MAX_ANGLE_DEGREES}
                        step={0.5}
                        value={crop.transform.angle}
                        onChange={(event) =>
                            setAngle(Number(event.target.value))
                        }
                        className="flex-1 accent-accent"
                    />
                    <span className="w-12 text-right tabular-nums">
                        {crop.transform.angle}°
                    </span>
                </label>
            </div>
        </div>
    );
}

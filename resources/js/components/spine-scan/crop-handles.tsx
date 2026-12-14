import type { KeyboardEvent, PointerEvent } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';
import { STAGE_HEIGHT, STAGE_WIDTH } from '@/lib/spine-scan/framing';
import type { Point, Rect, ResizeEdges } from '@/lib/spine-scan/framing';
import { cn } from '@/lib/utils';

export type CropHandleSpec = {
    label: TranslationKey;
    edges: ResizeEdges;
    /** Where the handle sits on the frame, as shares of its width and height. */
    anchor: Point;
    cursor: string;
};

export const CROP_HANDLES: readonly CropHandleSpec[] = [
    {
        label: 'Canto superior esquerdo',
        edges: { left: true, top: true },
        anchor: { x: 0, y: 0 },
        cursor: 'cursor-nwse-resize',
    },
    {
        label: 'Borda superior',
        edges: { top: true },
        anchor: { x: 0.5, y: 0 },
        cursor: 'cursor-ns-resize',
    },
    {
        label: 'Canto superior direito',
        edges: { right: true, top: true },
        anchor: { x: 1, y: 0 },
        cursor: 'cursor-nesw-resize',
    },
    {
        label: 'Borda direita',
        edges: { right: true },
        anchor: { x: 1, y: 0.5 },
        cursor: 'cursor-ew-resize',
    },
    {
        label: 'Canto inferior direito',
        edges: { right: true, bottom: true },
        anchor: { x: 1, y: 1 },
        cursor: 'cursor-nwse-resize',
    },
    {
        label: 'Borda inferior',
        edges: { bottom: true },
        anchor: { x: 0.5, y: 1 },
        cursor: 'cursor-ns-resize',
    },
    {
        label: 'Canto inferior esquerdo',
        edges: { left: true, bottom: true },
        anchor: { x: 0, y: 1 },
        cursor: 'cursor-nesw-resize',
    },
    {
        label: 'Borda esquerda',
        edges: { left: true },
        anchor: { x: 0, y: 0.5 },
        cursor: 'cursor-ew-resize',
    },
];

export const ARROW_DIRECTIONS: Partial<Record<string, Point>> = {
    ArrowLeft: { x: -1, y: 0 },
    ArrowRight: { x: 1, y: 0 },
    ArrowUp: { x: 0, y: -1 },
    ArrowDown: { x: 0, y: 1 },
};

const percent = (share: number): string => `${share * 100}%`;

export function stageStyleOf(point: Point): { left: string; top: string } {
    return {
        left: percent(point.x / STAGE_WIDTH),
        top: percent(point.y / STAGE_HEIGHT),
    };
}

export function frameStyleOf(rect: Rect): {
    left: string;
    top: string;
    width: string;
    height: string;
} {
    return {
        ...stageStyleOf(rect),
        width: percent(rect.width / STAGE_WIDTH),
        height: percent(rect.height / STAGE_HEIGHT),
    };
}

function pointOnFrame(spec: CropHandleSpec, rect: Rect): Point {
    return {
        x: rect.x + rect.width * spec.anchor.x,
        y: rect.y + rect.height * spec.anchor.y,
    };
}

export function CropHandle({
    spec,
    crop,
    onPointerDown,
    onNudge,
}: {
    spec: CropHandleSpec;
    crop: Rect;
    onPointerDown: (event: PointerEvent<HTMLButtonElement>) => void;
    onNudge: (direction: Point) => void;
}) {
    const { t } = useTranslation();

    function handleKeyDown(event: KeyboardEvent<HTMLButtonElement>) {
        const direction = ARROW_DIRECTIONS[event.key];

        if (direction === undefined) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        onNudge(direction);
    }

    return (
        <button
            type="button"
            aria-label={t(spec.label)}
            className={cn(
                'absolute flex size-6 -translate-1/2 touch-none items-center justify-center rounded-full focus-visible:outline-2 focus-visible:outline-accent',
                spec.cursor,
            )}
            style={stageStyleOf(pointOnFrame(spec, crop))}
            onPointerDown={(event) => {
                event.stopPropagation();
                onPointerDown(event);
            }}
            onDoubleClick={(event) => event.stopPropagation()}
            onKeyDown={handleKeyDown}
        >
            <span aria-hidden className="size-2.5 rounded-full bg-accent" />
        </button>
    );
}

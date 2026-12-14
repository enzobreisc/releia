import { useEffect, useRef } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { drawLoupe } from '@/lib/spine-scan/stage-view';
import type { Point } from '@/lib/spine-scan/perspective';

export const LOUPE_DIAMETER_PX = 120;
const LOUPE_OFFSET_PX = 110;
const BACKING_SIZE_PX = LOUPE_DIAMETER_PX * 2;

/** Centers the loupe above the pointer, to the side nearer the stage middle, so the finger never covers it. */
export function loupeCenterOf(
    pointer: Point,
    stage: { width: number; height: number },
): Point {
    const horizontal = pointer.x < stage.width / 2 ? 1 : -1;
    const vertical = pointer.y >= LOUPE_OFFSET_PX ? -1 : 1;

    return {
        x: pointer.x + horizontal * LOUPE_OFFSET_PX,
        y: pointer.y + vertical * LOUPE_OFFSET_PX,
    };
}

export function ScanLoupe({
    source,
    corner,
    sourceSide,
    position,
}: {
    source: HTMLCanvasElement;
    corner: Point;
    sourceSide: number;
    position: Point;
}) {
    const { t } = useTranslation();
    const canvasRef = useRef<HTMLCanvasElement>(null);

    useEffect(() => {
        if (canvasRef.current !== null) {
            drawLoupe(canvasRef.current, source, corner, sourceSide);
        }
    }, [source, corner, sourceSide]);

    return (
        <div
            role="img"
            aria-label={t('Lupa')}
            className="pointer-events-none absolute size-30 -translate-1/2 overflow-hidden rounded-full border-2 border-accent shadow-md"
            style={{ left: position.x, top: position.y }}
        >
            <canvas
                ref={canvasRef}
                width={BACKING_SIZE_PX}
                height={BACKING_SIZE_PX}
                className="size-full"
            />
            <span
                aria-hidden
                className="absolute top-1/2 left-0 h-px w-full bg-accent/70"
            />
            <span
                aria-hidden
                className="absolute top-0 left-1/2 h-full w-px bg-accent/70"
            />
        </div>
    );
}

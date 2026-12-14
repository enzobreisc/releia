import type { Point } from '@/lib/spine-scan/perspective';
import { STAGE_HEIGHT, STAGE_WIDTH } from '@/lib/spine-scan/stage-view';

const PERCENT = 100;

export function ScanOutline({ corners }: { corners: Point[] }) {
    const outline = corners.map((corner) => ({
        x: (corner.x / STAGE_WIDTH) * PERCENT,
        y: (corner.y / STAGE_HEIGHT) * PERCENT,
    }));
    const outlinePath = outline
        .map(
            (point, index) => `${index === 0 ? 'M' : 'L'}${point.x} ${point.y}`,
        )
        .join(' ');

    return (
        <svg
            aria-hidden
            viewBox={`0 0 ${PERCENT} ${PERCENT}`}
            preserveAspectRatio="none"
            className="pointer-events-none absolute inset-0 size-full"
        >
            <path
                fillRule="evenodd"
                className="fill-black/45"
                d={`M0 0H${PERCENT}V${PERCENT}H0Z ${outlinePath}Z`}
            />
            <path
                d={`${outlinePath}Z`}
                fill="none"
                strokeWidth={2}
                vectorEffect="non-scaling-stroke"
                className="stroke-accent"
            />
        </svg>
    );
}

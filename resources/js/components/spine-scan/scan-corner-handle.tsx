import type { KeyboardEvent, PointerEvent } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';
import { STAGE_HEIGHT, STAGE_WIDTH } from '@/lib/spine-scan/stage-view';
import type { Point } from '@/lib/spine-scan/perspective';

const ARROW_DIRECTIONS: Partial<Record<string, Point>> = {
    ArrowLeft: { x: -1, y: 0 },
    ArrowRight: { x: 1, y: 0 },
    ArrowUp: { x: 0, y: -1 },
    ArrowDown: { x: 0, y: 1 },
};
const NUDGE_PIXELS = 1;
const NUDGE_SHIFT_PIXELS = 10;

const percent = (share: number): string => `${share * 100}%`;

export function ScanCornerHandle({
    label,
    position,
    onPointerDown,
    onNudge,
}: {
    label: TranslationKey;
    position: Point;
    onPointerDown: (event: PointerEvent<HTMLButtonElement>) => void;
    onNudge: (direction: Point, pixels: number) => void;
}) {
    const { t } = useTranslation();

    function handleKeyDown(event: KeyboardEvent<HTMLButtonElement>) {
        const direction = ARROW_DIRECTIONS[event.key];

        if (direction === undefined) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        onNudge(direction, event.shiftKey ? NUDGE_SHIFT_PIXELS : NUDGE_PIXELS);
    }

    return (
        <button
            type="button"
            aria-label={t(label)}
            className="absolute flex size-6 -translate-1/2 cursor-move touch-none items-center justify-center rounded-full focus-visible:outline-2 focus-visible:outline-accent"
            style={{
                left: percent(position.x / STAGE_WIDTH),
                top: percent(position.y / STAGE_HEIGHT),
            }}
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

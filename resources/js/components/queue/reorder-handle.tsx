import type { KeyboardEvent, Ref } from 'react';
import { IconButton } from '@/components/form';
import { GripIcon } from '@/components/icons';
import { useTranslation } from '@/hooks/use-translation';

const ARROW_DELTAS: Record<string, number> = {
    ArrowUp: -1,
    ArrowDown: 1,
};

export function ReorderHandle({
    title,
    position,
    handleRef,
    onPress,
    onMove,
}: {
    title: string;
    position: string;
    handleRef: Ref<HTMLButtonElement>;
    onPress: () => void;
    onMove: (delta: number) => void;
}) {
    const { t } = useTranslation();

    function onKeyDown(event: KeyboardEvent<HTMLButtonElement>) {
        const delta = ARROW_DELTAS[event.key];

        if (delta === undefined) {
            return;
        }

        event.preventDefault();
        onMove(delta);
    }

    return (
        <IconButton
            ref={handleRef}
            variant="plain"
            size="sm"
            label={t('Mover :title, posição :position', { title, position })}
            className="cursor-grab active:cursor-grabbing"
            onPointerDown={onPress}
            onKeyDown={onKeyDown}
        >
            <GripIcon />
        </IconButton>
    );
}

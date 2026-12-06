import { buttonClass } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { ShelfGroup } from '@/types';

export function GroupChip({
    group,
    selected,
    onToggle,
}: {
    group: ShelfGroup;
    selected: boolean;
    onToggle: () => void;
}) {
    const { translateText, number } = useTranslation();

    return (
        <button
            type="button"
            aria-pressed={selected}
            onClick={onToggle}
            className={buttonClass({
                variant: selected ? 'primary' : 'secondary',
                size: 'sm',
            })}
        >
            {translateText(group.label)}
            <span className="font-mono text-label font-normal opacity-75">
                {number(group.count)}
            </span>
        </button>
    );
}

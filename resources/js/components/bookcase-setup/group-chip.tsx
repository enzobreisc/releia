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
    const { translateText } = useTranslation();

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
                {group.count}
            </span>
        </button>
    );
}

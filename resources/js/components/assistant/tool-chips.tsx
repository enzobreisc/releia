import { Chip } from '@/components/form';
import { CheckIcon } from '@/components/icons';

export const TURN_CHIP_CLASS =
    'h-7 gap-2 px-3 font-mono text-label font-normal text-secondary';

export function ToolChips({ labels }: { labels: string[] }) {
    return (
        <div className="flex flex-wrap gap-1.5">
            {labels.map((label) => (
                <Chip key={label} className={TURN_CHIP_CLASS}>
                    <CheckIcon width={12} height={12} className="text-accent" />
                    {label}
                </Chip>
            ))}
        </div>
    );
}

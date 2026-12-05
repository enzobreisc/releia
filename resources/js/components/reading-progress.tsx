import { cn } from '@/lib/utils';

export function ProgressBar({
    percent,
    className,
}: {
    percent: number | null;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'h-1.5 overflow-hidden rounded-full bg-border',
                className,
            )}
        >
            <div
                className="h-full rounded-full bg-text"
                style={{ width: `${percent ?? 0}%` }}
            />
        </div>
    );
}

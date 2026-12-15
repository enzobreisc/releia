import { cn } from '@/lib/utils';

export function PaceTile({
    label,
    value,
    caption,
    progress,
    onClick,
}: {
    label: string;
    value: string;
    caption: string | null;
    progress?: number;
    onClick?: () => void;
}) {
    const className = cn(
        'flex min-w-0 flex-col gap-1.5 rounded-sm',
        onClick && '-m-2 p-2 text-left hover:bg-elevated',
    );
    const content = (
        <>
            <span className="section-label">{label}</span>
            <span className="font-mono text-heading font-medium whitespace-nowrap">
                {value}
            </span>
            {progress !== undefined && (
                <span className="h-1 overflow-hidden rounded-full bg-elevated">
                    <span
                        className="block h-full bg-primary"
                        style={{ width: `${progress}%` }}
                    />
                </span>
            )}
            {caption !== null && (
                <span className="text-caption text-muted">{caption}</span>
            )}
        </>
    );

    if (onClick) {
        return (
            <button
                type="button"
                aria-haspopup="dialog"
                onClick={onClick}
                className={className}
            >
                {content}
            </button>
        );
    }

    return <div className={className}>{content}</div>;
}

import { cn } from '@/lib/utils';

export function PaceTile({
    label,
    value,
    caption,
    onClick,
}: {
    label: string;
    value: string;
    caption: string | null;
    onClick?: () => void;
}) {
    const className = cn(
        'flex min-w-0 flex-col gap-1.5 rounded-sm',
        onClick && '-m-2 p-2 text-left hover:bg-elevated',
    );
    const content = (
        <>
            <span className="section-label">{label}</span>
            <span className="font-mono text-heading font-medium">{value}</span>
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

import { initialsOf } from '@/lib/initials';

export function ReaderMonogram({ name }: { name: string | null }) {
    return (
        <span
            aria-hidden="true"
            className="grid size-16 shrink-0 place-items-center rounded-full bg-elevated font-display text-heading font-extrabold text-text inset-ring inset-ring-strong"
        >
            {initialsOf(name ?? '')}
        </span>
    );
}

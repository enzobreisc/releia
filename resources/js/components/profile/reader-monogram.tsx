import { ProfileIcon } from '@/components/icons';
import { initialsOf } from '@/lib/initials';

export function ReaderMonogram({ name }: { name: string | null }) {
    const initials = initialsOf(name ?? '');

    return (
        <span
            aria-hidden="true"
            className="grid size-16 shrink-0 place-items-center rounded-full bg-elevated font-display text-heading font-extrabold text-text inset-ring inset-ring-strong"
        >
            {initials === '' ? (
                <ProfileIcon width={28} height={28} />
            ) : (
                initials
            )}
        </span>
    );
}

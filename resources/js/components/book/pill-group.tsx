import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

const GROUP_CLASS = {
    radiogroup:
        'flex flex-wrap self-start rounded-full bg-surface p-1 inset-ring inset-ring-border',
    tablist:
        'inline-flex h-9 gap-0.5 self-start rounded-full bg-surface p-[3px] inset-ring inset-ring-border',
} as const;

const RADIO_OPTION_CLASS =
    'flex h-10 items-center gap-2 rounded-full px-3.5 text-caption font-bold';
const TAB_OPTION_CLASS =
    'inline-flex items-center justify-center gap-1.5 rounded-full px-3.5 text-caption font-semibold whitespace-nowrap transition-colors max-md:px-2.5';

export function PillGroup({
    role,
    label,
    children,
}: {
    role: 'radiogroup' | 'tablist';
    label: string;
    children: ReactNode;
}) {
    return (
        <div role={role} aria-label={label} className={GROUP_CLASS[role]}>
            {children}
        </div>
    );
}

export function PillOption({
    role,
    selected,
    onClick,
    children,
}: {
    role: 'radio' | 'tab';
    selected: boolean;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            role={role}
            aria-checked={role === 'radio' ? selected : undefined}
            aria-selected={role === 'tab' ? selected : undefined}
            onClick={onClick}
            className={cn(
                role === 'tab' ? TAB_OPTION_CLASS : RADIO_OPTION_CLASS,
                role === 'tab'
                    ? selected
                        ? 'bg-elevated text-text inset-ring inset-ring-strong'
                        : 'text-muted hover:text-text'
                    : selected
                      ? 'bg-active text-white'
                      : 'text-muted hover:text-text',
            )}
        >
            {children}
        </button>
    );
}

import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';

export const controlClass =
    'w-full border-0 bg-surface px-3.5 text-body font-medium text-text inset-ring inset-ring-strong placeholder:text-faint focus:inset-ring-accent focus:ring-3 focus:ring-accent/20 focus:outline-none disabled:opacity-40';

export function Field({
    label,
    hint,
    error,
    className,
    children,
}: {
    label: ReactNode;
    hint?: ReactNode;
    error?: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <label className={cn('flex min-w-0 flex-col gap-2', className)}>
            <span className="section-label">{label}</span>
            {children}
            {hint && <span className="text-caption text-muted">{hint}</span>}
            {error && (
                <span className="text-caption font-semibold text-danger">
                    {error}
                </span>
            )}
        </label>
    );
}

export function Input({ className, ...props }: ComponentProps<'input'>) {
    return (
        <input
            className={cn(controlClass, 'h-10 rounded-sm', className)}
            {...props}
        />
    );
}

export function Select({ className, ...props }: ComponentProps<'select'>) {
    return (
        <select
            className={cn(controlClass, 'h-10 rounded-sm', className)}
            {...props}
        />
    );
}

export function Textarea({ className, ...props }: ComponentProps<'textarea'>) {
    return (
        <textarea
            className={cn(
                controlClass,
                'min-h-28 resize-y rounded-sm py-2.5 leading-relaxed',
                className,
            )}
            {...props}
        />
    );
}

export type ButtonVariant = 'primary' | 'secondary' | 'text' | 'danger';
export type ButtonSize = 'sm' | 'md' | 'lg';

const buttonVariants: Record<ButtonVariant, string> = {
    primary: 'bg-primary text-white hover:bg-primary-hover',
    secondary:
        'bg-elevated text-text inset-ring inset-ring-strong hover:bg-active',
    text: 'bg-transparent px-1.5 text-link hover:text-text',
    danger: 'bg-danger-fill text-white hover:bg-danger-fill/85',
};

const buttonSizes: Record<ButtonSize, string> = {
    sm: 'h-8 px-3.5 text-caption',
    md: 'h-10 px-4.5 text-body',
    lg: 'h-12 px-6 text-body',
};

/** Button classes, also used on links styled as buttons. */
export function buttonClass({
    variant = 'primary',
    size = 'md',
    className,
}: {
    variant?: ButtonVariant;
    size?: ButtonSize;
    className?: string;
} = {}) {
    return cn(
        'inline-flex shrink-0 items-center justify-center gap-2 rounded-full font-semibold whitespace-nowrap transition-colors active:translate-y-px disabled:cursor-default disabled:opacity-40 disabled:active:translate-y-0',
        buttonSizes[size],
        buttonVariants[variant],
        className,
    );
}

export function Button({
    variant = 'primary',
    size = 'md',
    className,
    type = 'button',
    ...props
}: ComponentProps<'button'> & { variant?: ButtonVariant; size?: ButtonSize }) {
    return (
        <button
            type={type}
            className={buttonClass({ variant, size, className })}
            {...props}
        />
    );
}

type IconButtonVariant = 'filled' | 'plain';
type IconButtonSize = 'sm' | 'md';

const iconButtonVariants: Record<IconButtonVariant, string> = {
    filled: 'bg-elevated text-secondary hover:bg-active hover:text-text',
    plain: 'bg-transparent text-muted hover:bg-elevated hover:text-text',
};

const iconButtonSizes: Record<IconButtonSize, string> = {
    sm: 'size-8',
    md: 'size-10',
};

export function IconButton({
    label,
    variant = 'filled',
    size = 'md',
    className,
    type = 'button',
    ...props
}: Omit<ComponentProps<'button'>, 'aria-label'> & {
    label: string;
    variant?: IconButtonVariant;
    size?: IconButtonSize;
}) {
    return (
        <button
            type={type}
            aria-label={label}
            title={label}
            className={cn(
                'inline-flex shrink-0 items-center justify-center rounded-full text-body disabled:opacity-40',
                iconButtonSizes[size],
                iconButtonVariants[variant],
                className,
            )}
            {...props}
        />
    );
}

export type ChipTone = 'neutral' | 'accent' | 'warn' | 'danger';

const chipTones: Record<ChipTone, string> = {
    neutral: 'bg-active text-secondary',
    accent: 'bg-primary/16 text-link',
    warn: 'bg-warn-fill text-warn',
    danger: 'bg-danger-fill/20 text-danger',
};

export function chipClass(tone: ChipTone = 'neutral', className?: string) {
    return cn(
        'inline-flex h-6 shrink-0 items-center gap-1 rounded-full px-2.5 text-caption font-semibold whitespace-nowrap',
        chipTones[tone],
        className,
    );
}

export function Chip({
    tone,
    className,
    ...props
}: ComponentProps<'span'> & { tone?: ChipTone }) {
    return <span className={chipClass(tone, className)} {...props} />;
}

const choiceTones: Record<'accent' | 'warn', string> = {
    accent: 'bg-active text-text inset-ring-primary',
    warn: 'bg-warn-fill text-warn inset-ring-warn',
};

/** A chip you pick from a group (aria-pressed); it is a button, so it takes the 32 px height. */
export function ChoiceChip({
    selected,
    tone = 'accent',
    className,
    ...props
}: ComponentProps<'button'> & { selected: boolean; tone?: 'accent' | 'warn' }) {
    return (
        <button
            type="button"
            aria-pressed={selected}
            className={cn(
                'inline-flex h-8 shrink-0 items-center rounded-full px-3.5 text-caption font-semibold whitespace-nowrap inset-ring transition-colors',
                selected
                    ? choiceTones[tone]
                    : 'text-secondary inset-ring-strong hover:bg-active',
                className,
            )}
            {...props}
        />
    );
}

type SegmentedOption = Option & { count?: number };

export function Segmented({
    options,
    value,
    onChange,
    stretch = false,
    label,
    className,
}: {
    options: SegmentedOption[];
    value: string;
    onChange: (value: string) => void;
    stretch?: boolean;
    label?: string;
    className?: string;
}) {
    return (
        <div
            role="group"
            aria-label={label}
            className={cn(
                stretch ? 'grid w-full' : 'inline-flex',
                'h-9 gap-0.5 rounded-full bg-surface p-[3px] inset-ring inset-ring-border',
                className,
            )}
            style={
                stretch
                    ? {
                          gridTemplateColumns: `repeat(${options.length}, minmax(0, 1fr))`,
                      }
                    : undefined
            }
        >
            {options.map((option) => {
                const selected = option.value === value;

                return (
                    <button
                        key={option.value}
                        type="button"
                        aria-pressed={selected}
                        onClick={() => onChange(option.value)}
                        className={cn(
                            'inline-flex items-center justify-center gap-1.5 rounded-full px-3.5 text-caption font-semibold whitespace-nowrap transition-colors max-md:px-2.5',
                            selected
                                ? 'bg-elevated text-text inset-ring inset-ring-strong'
                                : 'text-muted hover:text-text',
                        )}
                    >
                        {option.label}
                        {option.count !== undefined && (
                            <span className="font-mono font-medium text-faint tabular-nums">
                                {option.count}
                            </span>
                        )}
                    </button>
                );
            })}
        </div>
    );
}

import type { ReactNode } from 'react';
import { IconButton } from '@/components/form';
import { usePopover } from '@/hooks/use-popover';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

/**
 * The popover shell behind every menu: a trigger, and a panel that closes on an outside
 * click or Escape. `panelClassName` places the panel and sets its width.
 */
export function PopoverMenu({
    trigger,
    wrapperClassName = 'relative',
    panelClassName,
    children,
}: {
    trigger: (state: { isOpen: boolean; toggle: () => void }) => ReactNode;
    wrapperClassName?: string;
    panelClassName: string;
    children: (close: () => void) => ReactNode;
}) {
    const popover = usePopover();

    return (
        <div ref={popover.ref} className={wrapperClassName}>
            {trigger({ isOpen: popover.isOpen, toggle: popover.toggle })}
            {popover.isOpen && (
                <div
                    role="menu"
                    className={cn(
                        'absolute top-full z-30 mt-2.5 flex flex-col rounded-md bg-elevated p-1.5 shadow-float inset-ring inset-ring-strong',
                        panelClassName,
                    )}
                >
                    {children(popover.close)}
                </div>
            )}
        </div>
    );
}

/**
 * With `fitToParent`, the menu spans the nearest positioned ancestor, for narrow spots
 * where a wide menu would be clipped.
 */
export function MoreMenu({
    label,
    triggerClassName,
    fitToParent = false,
    children,
}: {
    label?: string;
    triggerClassName?: string;
    fitToParent?: boolean;
    children: (close: () => void) => ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <PopoverMenu
            wrapperClassName={fitToParent ? 'static' : 'relative'}
            panelClassName={fitToParent ? 'inset-x-0' : 'right-0 w-67.5'}
            trigger={({ isOpen, toggle }) => (
                <IconButton
                    label={label ?? t('Mais ações')}
                    aria-haspopup="menu"
                    aria-expanded={isOpen}
                    onClick={toggle}
                    className={triggerClassName}
                >
                    ⋯
                </IconButton>
            )}
        >
            {children}
        </PopoverMenu>
    );
}

export function MenuItem({
    children,
    onClick,
    hint,
    shortcut,
    danger = false,
}: {
    children: string;
    onClick: () => void;
    hint?: string;
    shortcut?: string;
    danger?: boolean;
}) {
    return (
        <button
            type="button"
            role="menuitem"
            onClick={onClick}
            className={cn(
                'flex h-11 items-center justify-between rounded-xs px-3 text-left text-body font-semibold',
                danger
                    ? 'text-danger hover:bg-danger-fill/15'
                    : 'text-text hover:bg-active',
            )}
        >
            {children}
            {shortcut && (
                <span className="text-label font-normal text-muted max-md:hidden">
                    {shortcut}
                </span>
            )}
            {hint && (
                <span className="text-label font-normal text-muted">
                    {hint}
                </span>
            )}
        </button>
    );
}

export function MenuRadioItem({
    children,
    checked,
    dotClassName,
    onClick,
}: {
    children: string;
    checked: boolean;
    dotClassName: string;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            role="menuitemradio"
            aria-checked={checked}
            onClick={onClick}
            className={cn(
                'flex h-11 items-center gap-2.5 rounded-xs px-3 text-left text-body font-semibold text-text hover:bg-active',
                checked && 'bg-active',
            )}
        >
            <span
                aria-hidden="true"
                className={cn('size-1.5 rounded-full', dotClassName)}
            />
            {children}
        </button>
    );
}

export function MenuSeparator() {
    return <div role="separator" className="mx-2 my-1 h-px bg-strong" />;
}

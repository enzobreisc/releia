import { createContext, useContext } from 'react';
import type { ReactNode } from 'react';
import { useDiscardGuard } from '@/hooks/use-discard-guard';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { DiscardConfirmation } from './discard-confirmation';
import { Button, IconButton } from './form';
import { CloseIcon } from './icons';

const DialogCloseContext = createContext<(() => void) | null>(null);

export function Dialog({
    title,
    onClose,
    isDirty = false,
    scrollable = false,
    children,
    footer,
    className,
}: {
    title: string;
    onClose: () => void;
    /** Typed input that closing would lose: closing asks for confirmation first. */
    isDirty?: boolean;
    /** Long forms scroll inside the dialog on short screens; the footer stays in view. */
    scrollable?: boolean;
    children: ReactNode;
    footer?: ReactNode;
    className?: string;
}) {
    const { t } = useTranslation();
    const guard = useDiscardGuard({ isDirty, onClose });

    return (
        <DialogCloseContext value={guard.requestClose}>
            <div
                className={cn(
                    'fixed inset-0 z-50 flex justify-center overflow-y-auto scrim px-4 max-md:p-3',
                    scrollable
                        ? 'items-center py-6'
                        : 'items-start pt-[12vh] pb-8',
                )}
                onMouseDown={(event) => {
                    if (event.target === event.currentTarget) {
                        guard.requestClose();
                    }
                }}
            >
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label={title}
                    className={cn(
                        'flex w-full max-w-140 flex-col rounded-md bg-elevated shadow-float max-md:max-h-[calc(100dvh-1.5rem)] max-md:overflow-y-auto',
                        scrollable &&
                            'max-h-[calc(100dvh-3rem)] overflow-y-auto',
                        className,
                    )}
                >
                    <div className="flex items-center justify-between gap-4 px-6 pt-5">
                        <h2 className="font-display text-title font-semibold first-letter:uppercase">
                            {title}
                        </h2>
                        <IconButton
                            label={t('Fechar')}
                            variant="plain"
                            size="md"
                            onClick={guard.requestClose}
                            className="-my-1 -mr-2.75"
                        >
                            <CloseIcon width={18} height={18} />
                        </IconButton>
                    </div>
                    <div className="flex flex-col gap-4 px-6 py-5">
                        {children}
                    </div>
                    {(guard.isConfirming || footer) && (
                        <div className="sticky bottom-0 flex justify-end gap-2.5 border-t border-border bg-elevated px-6 py-4">
                            {guard.isConfirming ? (
                                <DiscardConfirmation
                                    message={t('Descartar alterações?')}
                                    onKeepEditing={guard.keepEditing}
                                    onDiscard={onClose}
                                />
                            ) : (
                                footer
                            )}
                        </div>
                    )}
                </div>
            </div>
        </DialogCloseContext>
    );
}

/** Cancel for any dialog: goes through the dialog's guard, so unsaved input asks first. */
export function DialogCancelButton({
    autoFocus = false,
}: {
    autoFocus?: boolean;
}) {
    const { t } = useTranslation();
    const requestClose = useContext(DialogCloseContext);

    if (requestClose === null) {
        throw new Error('DialogCancelButton must be rendered inside a Dialog');
    }

    return (
        <Button variant="text" autoFocus={autoFocus} onClick={requestClose}>
            {t('Cancelar')}
        </Button>
    );
}

export function DialogList({ items }: { items: string[] }) {
    return (
        <ul className="flex flex-col gap-1 rounded-sm bg-bg px-3.5 py-3 text-caption text-secondary inset-ring inset-ring-border">
            {items.map((item) => (
                <li key={item}>{item}</li>
            ))}
        </ul>
    );
}

export function DialogChoice({
    title,
    badge,
    description,
    onClick,
    recommended = false,
    autoFocus = false,
}: {
    title: string;
    badge?: string;
    description: string;
    onClick: () => void;
    recommended?: boolean;
    autoFocus?: boolean;
}) {
    return (
        <button
            type="button"
            autoFocus={autoFocus}
            onClick={onClick}
            className={cn(
                'flex flex-col gap-1 rounded-md px-4 py-3.5 text-left inset-ring',
                recommended
                    ? 'bg-active inset-ring-accent hover:bg-elevated'
                    : 'inset-ring-strong hover:bg-active',
            )}
        >
            <span className="text-body font-bold">
                {title}{' '}
                {badge && (
                    <span className="font-mono text-label text-link">
                        {badge}
                    </span>
                )}
            </span>
            <span className="text-caption font-medium text-secondary">
                {description}
            </span>
        </button>
    );
}

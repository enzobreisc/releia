import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useAutoDismiss } from '@/hooks/use-auto-dismiss';
import { useTranslation } from '@/hooks/use-translation';
import { UNDO_WINDOW_MS, undoRequest } from '@/lib/undo';
import { cn } from '@/lib/utils';
import type { Toast } from '@/types';
import { CloseIcon } from './icons';
import { buttonClass, IconButton } from './form';

const MAX_VISIBLE = 3;

const TOAST_DURATION_MS = 6000;

let lastUndo: { token: string; at: number } | null = null;

function runUndo(token: string) {
    lastUndo = null;
    undoRequest(token);
}

function isEditable(target: EventTarget | null): boolean {
    return (
        target instanceof HTMLElement &&
        (target.isContentEditable ||
            ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName))
    );
}

/**
 * Action notices (App\Support\Toast). `corner` is centred on the content column,
 * above the phone tab bar; `bar` is the strip of the menu bar window, above the footer.
 */
export function Toaster({
    variant = 'corner',
    sidebarCollapsed = false,
}: {
    variant?: 'corner' | 'bar';
    sidebarCollapsed?: boolean;
}) {
    const toast = usePage().props.toast;
    const [items, setItems] = useState<Toast[]>([]);
    const [seen, setSeen] = useState<string | null>(null);

    // Each new server notice enters the stack once. Only the last action can be undone:
    // any new action (success notice) removes undo from the previous notices.
    if (toast && toast.id !== seen) {
        const supersedes = toast.kind === 'success';

        setSeen(toast.id);
        setItems((list) =>
            [
                ...(supersedes
                    ? list.map((item) => ({ ...item, undo: null }))
                    : list),
                toast,
            ].slice(-MAX_VISIBLE),
        );

        if (supersedes) {
            lastUndo = toast.undo
                ? { token: toast.undo, at: Date.now() }
                : null;
        }
    }

    function dismiss(id: string) {
        setItems((list) => list.filter((item) => item.id !== id));
    }

    useEffect(() => {
        function onKeyDown(event: KeyboardEvent) {
            const key = event.key.toLowerCase();

            if (
                key === 'z' &&
                event.metaKey &&
                !event.shiftKey &&
                !isEditable(event.target) &&
                lastUndo !== null &&
                Date.now() - lastUndo.at < UNDO_WINDOW_MS
            ) {
                event.preventDefault();
                runUndo(lastUndo.token);
            }

            // Esc closes the most recent notice, but does not fight with open dialogs and menus.
            if (
                key === 'escape' &&
                !document.querySelector('[role="dialog"], [role="menu"]')
            ) {
                setItems((list) => list.slice(0, -1));
            }
        }

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    if (items.length === 0) {
        return null;
    }

    return (
        <div
            aria-live="polite"
            className={cn(
                'z-60 flex flex-col items-center gap-2',
                variant === 'corner'
                    ? cn(
                          'pointer-events-none fixed inset-x-0 bottom-6 max-md:inset-x-3 max-md:bottom-20',
                          sidebarCollapsed ? 'md:left-14' : 'md:left-61',
                      )
                    : 'fixed inset-x-3 bottom-9',
            )}
        >
            {items.map((item) => (
                <ToastItem
                    key={item.id}
                    toast={item}
                    compact={variant === 'bar'}
                    onClose={() => dismiss(item.id)}
                />
            ))}
        </div>
    );
}

function ToastItem({
    toast,
    compact,
    onClose,
}: {
    toast: Toast;
    compact: boolean;
    onClose: () => void;
}) {
    const { t } = useTranslation();
    const [hovered, setHovered] = useState(false);
    const [focused, setFocused] = useState(false);
    const error = toast.kind === 'error';
    const paused = hovered || focused;

    useAutoDismiss(onClose, TOAST_DURATION_MS, { enabled: !error, paused });

    function act() {
        const action = toast.action;

        if (!action) {
            return;
        }

        onClose();
        router.visit(action.url, {
            method: action.method,
            data: action.data ?? {},
            preserveScroll: action.method !== 'get',
        });
    }

    return (
        <div
            role={error ? 'alert' : 'status'}
            onMouseEnter={() => setHovered(true)}
            onMouseLeave={() => setHovered(false)}
            onFocus={() => setFocused(true)}
            onBlur={(event) => {
                if (!event.currentTarget.contains(event.relatedTarget)) {
                    setFocused(false);
                }
            }}
            className={cn(
                'pointer-events-auto relative flex w-full animate-[toast-in_180ms_ease-out] flex-col gap-2 overflow-hidden rounded-md bg-elevated py-3 pr-2.5 pl-4 shadow-float max-md:gap-1.5 max-md:py-2.5',
                !compact && 'max-w-110',
                error && 'inset-ring inset-ring-danger-line',
            )}
        >
            <div className="flex items-start gap-2.5">
                <span
                    aria-hidden="true"
                    className={cn(
                        'mt-px flex size-5 shrink-0 items-center justify-center rounded-full text-label font-bold',
                        error
                            ? 'bg-danger-fill/30 text-danger'
                            : 'bg-heat-1 text-link',
                    )}
                >
                    {error ? '!' : '✓'}
                </span>
                <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                    <span className="text-caption font-semibold">
                        {toast.title}
                    </span>
                    {toast.sub && (
                        <span
                            className={cn(
                                'text-caption text-muted',
                                compact ? 'truncate' : 'line-clamp-2',
                            )}
                        >
                            {toast.sub}
                        </span>
                    )}
                </span>
                <IconButton
                    label={t('Fechar')}
                    variant="plain"
                    size="sm"
                    onClick={onClose}
                    className="-mt-1"
                >
                    <CloseIcon />
                </IconButton>
            </div>
            {/* Buttons on their own row: the title is never squeezed. */}
            {(toast.action || toast.undo) && (
                <div className="flex flex-wrap justify-end gap-1.5 pr-1">
                    {toast.action && (
                        <button
                            type="button"
                            onClick={act}
                            className={buttonClass({
                                variant: 'text',
                                size: 'sm',
                            })}
                        >
                            {toast.action.label}
                        </button>
                    )}
                    {toast.undo && (
                        <button
                            type="button"
                            onClick={() => {
                                onClose();
                                runUndo(toast.undo!);
                            }}
                            className={buttonClass({
                                variant: 'text',
                                size: 'sm',
                            })}
                        >
                            {compact ? (
                                t('Desfazer')
                            ) : (
                                <>
                                    {t('Desfazer')}
                                    <span className="max-md:hidden"> ⌘Z</span>
                                </>
                            )}
                        </button>
                    )}
                </div>
            )}
            {/* Visual countdown only; useAutoDismiss closes the notice. Errors stay until closed. */}
            {!error && (
                <span
                    aria-hidden="true"
                    style={{
                        animationDuration: `${TOAST_DURATION_MS}ms`,
                        animationPlayState: paused ? 'paused' : 'running',
                    }}
                    className="absolute bottom-0 left-0 h-0.5 animate-[toast-timer_6s_linear_forwards] bg-accent"
                />
            )}
        </div>
    );
}

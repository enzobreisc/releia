import { Link, usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { ChevronRightIcon } from '@/components/icons';
import { useTranslation } from '@/hooks/use-translation';
import { isActive, moreMenuItems } from '@/lib/navigation';
import { cn } from '@/lib/utils';
import type { NavItem } from '@/types';

export function MobileMenuSheet({ onClose }: { onClose: () => void }) {
    const { url, props } = usePage();
    const { t } = useTranslation();

    useEffect(() => {
        function onKeyDown(event: KeyboardEvent) {
            if (event.key === 'Escape') {
                onClose();
            }
        }

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [onClose]);

    return (
        <div
            className="fixed inset-0 z-50 flex items-end bg-bg/75 backdrop-blur-sm md:hidden"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-label={t('Mais')}
                className="flex max-h-[85dvh] w-full flex-col overflow-y-auto rounded-t-md border-t border-strong bg-elevated px-4.5 pt-3 pb-7"
            >
                <span
                    aria-hidden="true"
                    className="mx-auto mb-4 h-1 w-10 rounded-full bg-strong"
                />
                <h2 className="mb-2 font-display text-title font-extrabold">
                    {t('Mais')}
                </h2>
                <nav className="flex flex-col">
                    {moreMenuItems.map((item) => (
                        <MenuLink
                            key={item.href}
                            item={item}
                            active={isActive(url, item.href)}
                            count={
                                item.count
                                    ? props.counts[item.count]
                                    : undefined
                            }
                            onNavigate={onClose}
                        />
                    ))}
                </nav>
            </div>
        </div>
    );
}

function MenuLink({
    item,
    active,
    count,
    onNavigate,
}: {
    item: NavItem;
    active: boolean;
    count?: number;
    onNavigate: () => void;
}) {
    const { t, number } = useTranslation();

    return (
        <Link
            href={item.href}
            onClick={onNavigate}
            aria-current={active ? 'page' : undefined}
            className={cn(
                'flex h-13 items-center gap-3 border-b border-border text-body font-semibold last:border-b-0',
                active ? 'font-bold text-text' : 'text-nav',
            )}
        >
            <item.icon
                width={18}
                height={18}
                strokeWidth={1.9}
                className={cn('shrink-0', active && 'text-accent')}
            />
            <span className="truncate">{t(item.title)}</span>
            {count !== undefined && (
                <span className="ml-auto font-mono text-label font-normal text-faint">
                    {number(count)}
                </span>
            )}
            <ChevronRightIcon
                width={14}
                height={14}
                className={cn(
                    'shrink-0 text-faint',
                    count === undefined && 'ml-auto',
                )}
            />
        </Link>
    );
}

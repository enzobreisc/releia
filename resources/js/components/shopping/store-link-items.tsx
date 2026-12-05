import { router, usePage } from '@inertiajs/react';
import type { MouseEvent } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { open as openShopping } from '@/routes/shopping';
import type { ShoppingEntry } from '@/types/queue';

/**
 * In the native app the link opens in the browser through the server, because the
 * window does not open tabs; in the browser it opens in a new tab.
 */
export function StoreLinkItems({
    item,
    onOpen,
}: {
    item: ShoppingEntry;
    onOpen: () => void;
}) {
    const { native } = usePage().props;
    const { t } = useTranslation();

    function openLink(event: MouseEvent<HTMLAnchorElement>, store?: string) {
        onOpen();

        if (native) {
            event.preventDefault();
            router.post(openShopping.url(item.id), store ? { store } : {}, {
                preserveScroll: true,
            });
        }
    }

    const links: { key: string; label: string; url: string; store?: string }[] =
        [
            ...(item.saved_link
                ? [
                      {
                          key: 'saved',
                          label: t('Link salvo'),
                          url: item.saved_link,
                      },
                  ]
                : []),
            ...item.stores.map((store) => ({
                key: store.key,
                label: store.label,
                url: store.url,
                store: store.key,
            })),
        ];

    return (
        <>
            <div
                role="none"
                className="px-3 pt-2.5 text-label font-bold text-faint"
            >
                {t('Ver nas lojas')}
            </div>
            {links.map((link) => (
                <a
                    key={link.key}
                    role="menuitem"
                    href={link.url}
                    target="_blank"
                    rel="noreferrer"
                    onClick={(event) => openLink(event, link.store)}
                    className="flex h-11 items-center justify-between rounded-xs px-3 text-body font-semibold text-text hover:bg-active"
                >
                    {link.label}
                    <span className="text-muted">↗</span>
                </a>
            ))}
            <div role="none" className="px-3 pt-1 pb-1.5 text-label text-faint">
                {item.isbn
                    ? t('Busca pelo ISBN da edição.')
                    : t('Sem ISBN: busca por título e autor.')}
            </div>
        </>
    );
}

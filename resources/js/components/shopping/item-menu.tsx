import { router } from '@inertiajs/react';
import { MenuItem, MenuSeparator, MoreMenu } from '@/components/menu';
import { StoreLinkItems } from '@/components/shopping/store-link-items';
import { useTranslation } from '@/hooks/use-translation';
import {
    destroy as destroyShopping,
    price as lookupPrice,
    priority,
    unbuy,
} from '@/routes/shopping';
import type { ShoppingEntry } from '@/types/queue';

export function PendingItemMenu({
    item,
    isSelected,
    onToggleSelect,
}: {
    item: ShoppingEntry;
    isSelected: boolean;
    onToggleSelect: () => void;
}) {
    const { t } = useTranslation();

    return (
        <MoreMenu label={t('Mais ações para :title', { title: item.title })}>
            {(closeMenu) => (
                <>
                    <MenuItem
                        onClick={() => {
                            closeMenu();
                            router.patch(
                                priority.url(item.id),
                                { is_priority: !item.is_priority },
                                { preserveScroll: true },
                            );
                        }}
                    >
                        {item.is_priority
                            ? t('Tirar de comprar agora')
                            : t('Marcar para comprar agora')}
                    </MenuItem>
                    <StoreLinkItems item={item} onOpen={closeMenu} />
                    {item.isbn && (
                        <MenuItem
                            hint={t('Estante Virtual')}
                            onClick={() => {
                                closeMenu();
                                router.post(
                                    lookupPrice.url(item.id),
                                    {},
                                    { preserveScroll: true },
                                );
                            }}
                        >
                            {t('Buscar preço')}
                        </MenuItem>
                    )}
                    <MenuItem
                        onClick={() => {
                            closeMenu();
                            onToggleSelect();
                        }}
                    >
                        {isSelected ? t('Tirar da seleção') : t('Selecionar')}
                    </MenuItem>
                    <MenuSeparator />
                    <DeleteItemOption item={item} onDelete={closeMenu} />
                </>
            )}
        </MoreMenu>
    );
}

export function BoughtItemMenu({ item }: { item: ShoppingEntry }) {
    const { t } = useTranslation();

    return (
        <MoreMenu label={t('Mais ações para :title', { title: item.title })}>
            {(closeMenu) => (
                <>
                    <MenuItem
                        onClick={() => {
                            closeMenu();
                            router.post(
                                unbuy.url(item.id),
                                {},
                                { preserveScroll: true },
                            );
                        }}
                    >
                        {t('Desmarcar compra')}
                    </MenuItem>
                    <MenuSeparator />
                    <DeleteItemOption item={item} onDelete={closeMenu} />
                </>
            )}
        </MoreMenu>
    );
}

function DeleteItemOption({
    item,
    onDelete,
}: {
    item: ShoppingEntry;
    onDelete: () => void;
}) {
    const { t } = useTranslation();

    return (
        <MenuItem
            danger
            onClick={() => {
                onDelete();
                router.delete(destroyShopping.url(item.id), {
                    preserveScroll: true,
                });
            }}
        >
            {t('Remover da lista')}
        </MenuItem>
    );
}

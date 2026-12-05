import { router } from '@inertiajs/react';
import { IconButton } from '@/components/form';
import { MenuItem, PopoverMenu } from '@/components/menu';
import { useTranslation } from '@/hooks/use-translation';
import { preference } from '@/routes/shopping';

export function ShoppingOptionsMenu({
    queueOnBuy,
    onSelectAll,
}: {
    queueOnBuy: boolean;
    onSelectAll: () => void;
}) {
    const { t } = useTranslation();

    return (
        <PopoverMenu
            panelClassName="right-0 w-80"
            trigger={({ isOpen, toggle }) => (
                <IconButton
                    label={t('Opções da lista')}
                    aria-haspopup="menu"
                    aria-expanded={isOpen}
                    onClick={toggle}
                >
                    ⋯
                </IconButton>
            )}
        >
            {(close) => (
                <>
                    <MenuItem
                        description={
                            queueOnBuy
                                ? t(
                                      'Marcar o livro como "Quero ler" e colocá-lo na fila.',
                                  )
                                : t(
                                      'Marcar o livro como "Quero ler", sem colocá-lo na fila.',
                                  )
                        }
                        onClick={() => {
                            close();
                            router.put(
                                preference.url(),
                                { queue_on_buy: !queueOnBuy },
                                { preserveScroll: true },
                            );
                        }}
                    >
                        {queueOnBuy
                            ? t('Ao comprar: quero ler e fila')
                            : t('Ao comprar: só quero ler')}
                    </MenuItem>
                    <MenuItem
                        onClick={() => {
                            close();
                            onSelectAll();
                        }}
                    >
                        {t('Selecionar todos')}
                    </MenuItem>
                </>
            )}
        </PopoverMenu>
    );
}

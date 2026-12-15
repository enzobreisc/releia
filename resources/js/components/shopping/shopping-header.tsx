import { Button } from '@/components/form';
import { PlusIcon } from '@/components/icons';
import { ShoppingOptionsMenu } from '@/components/shopping/shopping-options-menu';
import { useTranslation } from '@/hooks/use-translation';
import type { ShoppingTotals } from '@/types/queue';

export function ShoppingHeader({
    totals,
    queueOnBuy,
    isAdding,
    onToggleAdding,
    onSelectAll,
}: {
    totals: ShoppingTotals;
    queueOnBuy: boolean;
    isAdding: boolean;
    onToggleAdding: () => void;
    onSelectAll: () => void;
}) {
    const { t, plural, formatBRL } = useTranslation();

    return (
        <header className="flex flex-wrap items-end justify-between gap-4">
            <h1 className="sr-only">{t('Compras')}</h1>
            <div className="flex flex-col gap-2.5">
                <p className="section-label">
                    {t('Lista de compras · :items', {
                        items: plural(totals.pending_count, 'item', 'itens'),
                    })}
                </p>
                <span className="font-display text-display leading-none font-extrabold">
                    {formatBRL(totals.pending_cents)}
                </span>
            </div>
            <div className="flex items-center gap-2.5">
                <ShoppingOptionsMenu
                    queueOnBuy={queueOnBuy}
                    onSelectAll={onSelectAll}
                />
                <Button aria-expanded={isAdding} onClick={onToggleAdding}>
                    <PlusIcon />
                    {t('Adicionar à lista')}
                </Button>
            </div>
        </header>
    );
}

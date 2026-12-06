import { router } from '@inertiajs/react';
import { useState } from 'react';
import { cardClass } from '@/components/card';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { sumPrices } from '@/lib/shopping';
import { buyMany, destroyMany } from '@/routes/shopping';
import type { ShoppingEntry } from '@/types/queue';

export function SelectionBar({
    items,
    onClear,
}: {
    items: ShoppingEntry[];
    onClear: () => void;
}) {
    const { t, plural, formatBRL } = useTranslation();
    const [isProcessing, setIsProcessing] = useState(false);
    const ids = items.map((item) => item.id);
    const totalCents = sumPrices(items);
    const withoutPrice = items.filter(
        (item) => item.estimated_price_cents === null,
    ).length;

    const requestOptions = {
        preserveScroll: true,
        onStart: () => setIsProcessing(true),
        onFinish: () => setIsProcessing(false),
        onSuccess: onClear,
    };

    return (
        <div
            role="region"
            aria-label={t('Seleção')}
            className={cardClass(
                'sticky bottom-4 z-20 flex flex-wrap items-center gap-x-6 gap-y-3 rounded-md px-5 py-3.5 shadow-float inset-ring-strong',
            )}
        >
            <div className="flex flex-1 flex-col gap-0.5">
                <span className="text-body font-bold text-secondary">
                    {plural(items.length, 'selecionado', 'selecionados')}
                </span>
                <span className="flex items-baseline gap-2">
                    <span className="font-display text-heading font-extrabold">
                        {formatBRL(totalCents)}
                    </span>
                    {withoutPrice > 0 && (
                        <span className="text-caption font-semibold text-warn">
                            {t('+ :count sem preço', { count: withoutPrice })}
                        </span>
                    )}
                </span>
            </div>
            <div className="flex flex-wrap items-center gap-2">
                <Button variant="secondary" size="sm" onClick={onClear}>
                    {t('Limpar')}
                </Button>
                <Button
                    variant="danger"
                    size="sm"
                    disabled={isProcessing}
                    onClick={() =>
                        router.delete(destroyMany.url(), {
                            data: { ids },
                            ...requestOptions,
                        })
                    }
                >
                    {t('Remover da lista')}
                </Button>
                <Button
                    size="sm"
                    disabled={isProcessing}
                    onClick={() =>
                        router.post(buyMany.url(), { ids }, requestOptions)
                    }
                >
                    {t('Marcar como comprado')}
                </Button>
            </div>
        </div>
    );
}

import { router } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { Button, Chip } from '@/components/form';
import { PendingItemMenu } from '@/components/shopping/item-menu';
import { PriceEditor } from '@/components/shopping/price-editor';
import { SelectCheckbox } from '@/components/shopping/select-checkbox';
import { useTranslation } from '@/hooks/use-translation';
import { buy } from '@/routes/shopping';
import type { ShoppingEntry } from '@/types/queue';

export function ShoppingRow({
    item,
    isSelected,
    isSelectionMode,
    onToggleSelect,
}: {
    item: ShoppingEntry;
    isSelected: boolean;
    isSelectionMode: boolean;
    onToggleSelect: () => void;
}) {
    const { t } = useTranslation();

    return (
        <li className="flex flex-wrap items-center gap-x-4 gap-y-3 border-b px-4.5 py-3.5 last:border-b-0">
            {isSelectionMode && (
                <SelectCheckbox
                    title={item.title}
                    isSelected={isSelected}
                    onToggle={onToggleSelect}
                />
            )}
            <BookCover
                src={item.cover_url}
                title={item.title}
                author={item.author}
                className="w-11"
            />
            <div className="flex min-w-0 flex-[1_1_220px] flex-col items-start gap-1.5">
                <span className="text-body font-extrabold break-words">
                    {item.title}
                </span>
                <span className="text-caption font-medium break-words text-muted">
                    {item.author || t('Autor não informado')}
                </span>
                <span className="flex flex-wrap items-center gap-1.5">
                    {item.is_priority && (
                        <Chip tone="accent">{t('Comprar agora')}</Chip>
                    )}
                    <Chip>{item.store_label}</Chip>
                </span>
            </div>
            <PriceEditor item={item} className="min-w-27.5" />
            <div className="flex items-center gap-1.5">
                <Button
                    variant="secondary"
                    size="sm"
                    onClick={() =>
                        router.post(
                            buy.url(item.id),
                            {},
                            { preserveScroll: true },
                        )
                    }
                >
                    {t('Marcar como comprado')}
                </Button>
                <PendingItemMenu
                    item={item}
                    isSelected={isSelected}
                    onToggleSelect={onToggleSelect}
                />
            </div>
        </li>
    );
}

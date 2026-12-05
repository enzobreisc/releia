import { cardClass } from '@/components/card';
import { SectionTitle } from '@/components/page-header';
import { ShoppingRow } from '@/components/shopping/shopping-row';
import { useTranslation } from '@/hooks/use-translation';
import type { ShoppingEntry } from '@/types/queue';

export function ShoppingGroup({
    title,
    subtotalCents,
    items,
    isSelectionMode,
    isSelected,
    onToggleSelect,
}: {
    title: string;
    subtotalCents: number;
    items: ShoppingEntry[];
    isSelectionMode: boolean;
    isSelected: (id: number) => boolean;
    onToggleSelect: (id: number) => void;
}) {
    const { formatBRL } = useTranslation();

    return (
        <section aria-label={title} className="flex flex-col gap-4">
            <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                <SectionTitle>{title}</SectionTitle>
                <span className="font-mono text-caption text-secondary">
                    {formatBRL(subtotalCents)}
                </span>
            </div>
            <ul className={cardClass('flex flex-col')}>
                {items.map((item) => (
                    <ShoppingRow
                        key={item.id}
                        item={item}
                        isSelected={isSelected(item.id)}
                        isSelectionMode={isSelectionMode}
                        onToggleSelect={() => onToggleSelect(item.id)}
                    />
                ))}
            </ul>
        </section>
    );
}

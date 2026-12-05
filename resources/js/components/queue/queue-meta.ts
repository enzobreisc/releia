import type { useTranslation } from '@/hooks/use-translation';
import type { QueueEntry } from '@/types/queue';

type Translator = ReturnType<typeof useTranslation>;

export function queueVolume(
    item: QueueEntry,
    { t, plural, number }: Translator,
): string {
    const parts = [
        item.pages
            ? t(':pages págs', { pages: number(item.pages) })
            : t('sem número de páginas'),
    ];

    if (item.estimated_days !== null) {
        parts.push(`~${plural(item.estimated_days, 'dia', 'dias')}`);
    }

    return parts.join(' · ');
}

export function queueFinish(
    item: QueueEntry,
    { t, shortDate }: Translator,
): string | null {
    return item.finishes_on
        ? t('termina ~:date', { date: shortDate(item.finishes_on) })
        : null;
}

export function queueMeta(item: QueueEntry, translator: Translator): string {
    return [queueVolume(item, translator), queueFinish(item, translator)]
        .filter((part): part is string => part !== null)
        .join(' · ');
}

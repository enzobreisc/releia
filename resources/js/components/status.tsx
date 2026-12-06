import { type ChipTone, Chip } from '@/components/form';
import type { TranslationKey } from '@/lib/i18n';

/** The four shelves, as the server sends them (ReadingStatus). */
export type Status = 'want_to_read' | 'reading' | 'read' | 'abandoned';

export const STATUS_LABELS: Record<Status, TranslationKey> = {
    want_to_read: 'Quero ler',
    reading: 'Lendo',
    read: 'Lido',
    abandoned: 'Abandonado',
};

export function isStatus(value: string | null): value is Status {
    return value !== null && value in STATUS_LABELS;
}

function statusTone(status: string): ChipTone {
    switch (status) {
        case 'reading':
            return 'accent';
        case 'abandoned':
            return 'warn';
        default:
            return 'neutral';
    }
}

export function StatusBadge({
    status,
    label,
}: {
    status: string;
    label: string;
}) {
    return (
        <Chip tone={statusTone(status)} className="self-start">
            {label}
        </Chip>
    );
}

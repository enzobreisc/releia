import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';

export function DiscardConfirmation({
    message,
    onKeepEditing,
    onDiscard,
}: {
    message: string;
    onKeepEditing: () => void;
    onDiscard: () => void;
}) {
    const { t } = useTranslation();

    return (
        <div
            role="alert"
            className="flex w-full flex-wrap items-center gap-2 rounded-sm bg-warn-fill px-3.5 py-3 text-caption text-warn inset-ring inset-ring-warn-line"
        >
            <span className="flex-1">{message}</span>
            <Button
                variant="secondary"
                size="sm"
                autoFocus
                onClick={onKeepEditing}
            >
                {t('Continuar editando')}
            </Button>
            <Button variant="danger" size="sm" onClick={onDiscard}>
                {t('Descartar')}
            </Button>
        </div>
    );
}

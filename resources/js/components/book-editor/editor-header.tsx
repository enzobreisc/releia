import { IconButton } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';

export function EditorHeader({ onClose }: { onClose: () => void }) {
    const { t } = useTranslation();

    return (
        <>
            <div className="flex h-9 shrink-0 app-drag" />
            <div className="flex items-center justify-between gap-4 border-b border-border px-6 pt-5 pb-4">
                <h2 className="font-display text-title font-semibold first-letter:uppercase">
                    {t('editar dados')}
                </h2>
                <IconButton
                    label={t('Fechar')}
                    variant="plain"
                    size="sm"
                    onClick={onClose}
                >
                    ×
                </IconButton>
            </div>
        </>
    );
}

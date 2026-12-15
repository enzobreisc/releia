import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';

export function SettingsSaveBar({
    changeCount,
    isSaving,
    onDiscard,
}: {
    changeCount: number;
    isSaving: boolean;
    onDiscard: () => void;
}) {
    const { t, plural } = useTranslation();

    if (changeCount === 0) {
        return null;
    }

    return (
        <div
            role="status"
            className="sticky bottom-4 z-10 flex flex-wrap items-center justify-between gap-3 rounded-sm bg-elevated px-4 py-3 shadow-float inset-ring inset-ring-border"
        >
            <span className="text-body font-semibold">
                {plural(
                    changeCount,
                    'alteração não salva',
                    'alterações não salvas',
                )}
            </span>
            <div className="flex gap-2">
                <Button variant="text" onClick={onDiscard}>
                    {t('Descartar')}
                </Button>
                <Button type="submit" disabled={isSaving}>
                    {t('Salvar alterações')}
                </Button>
            </div>
        </div>
    );
}

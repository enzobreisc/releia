import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';

export function EditorFooter({
    processing,
    changed,
    onCancel,
    onSave,
}: {
    processing: boolean;
    changed: number;
    onCancel: () => void;
    onSave: () => void;
}) {
    const { t, plural } = useTranslation();

    return (
        <div className="flex items-center justify-end gap-2.5 border-t border-border px-6 py-4">
            <span className="mr-auto text-caption text-muted">
                {changed === 0
                    ? t('sem alterações')
                    : plural(changed, 'alteração', 'alterações')}
            </span>
            <Button variant="secondary" onClick={onCancel}>
                {t('Cancelar')}
            </Button>
            <Button onClick={onSave} disabled={processing || changed === 0}>
                {processing ? t('Salvando…') : t('Salvar')}
                <span className="text-label opacity-85 max-md:hidden">⌘S</span>
            </Button>
        </div>
    );
}

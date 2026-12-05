import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';

export function DismissedSuggestion({
    title,
    onUndo,
}: {
    title: string;
    onUndo: () => void;
}) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-wrap items-center justify-between gap-2 py-2.5 text-caption text-muted">
            <span className="min-w-0">
                {t(':title · Sem interesse', { title })}
            </span>
            <Button variant="text" size="sm" onClick={onUndo}>
                {t('Desfazer')}
            </Button>
        </div>
    );
}

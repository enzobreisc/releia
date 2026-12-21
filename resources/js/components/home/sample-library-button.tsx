import { router } from '@inertiajs/react';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { store } from '@/routes/sample-library';

export function SampleLibraryButton() {
    const { t } = useTranslation();

    return (
        <div className="flex flex-wrap items-center gap-4">
            <Button
                variant="secondary"
                onClick={() => router.post(store.url())}
            >
                {t('Carregar biblioteca de exemplo')}
            </Button>
            <p className="text-caption text-muted">
                {t(
                    'Dados de exemplo para explorar o app. Dá para remover os livros depois.',
                )}
            </p>
        </div>
    );
}

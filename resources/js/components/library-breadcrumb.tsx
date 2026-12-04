import { Link } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';
import { index as libraryIndex } from '@/routes/library';

export function LibraryBreadcrumb({ current }: { current: string }) {
    const { t } = useTranslation();

    return (
        <Link
            href={libraryIndex.url()}
            className="-mb-3 self-start text-caption font-semibold text-secondary hover:text-text"
        >
            {t('Biblioteca')}
            <span className="text-muted"> / {current}</span>
        </Link>
    );
}
